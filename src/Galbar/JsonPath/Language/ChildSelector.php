<?php
/**
 * Copyright 2021 Alessio Linares
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *     http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

namespace JsonPath\Language;

class ChildSelector
{
    public static function match($jsonPath, &$match, $offset=0)
    {
        if ($jsonPath[$offset] != Token::SELECTOR_BEGIN) {
            return false;
        }
        $initialOffset = $offset;
        $offset += 1;
        $parenCount = 0;
        $bracesCount = 1;
        $length = strlen($jsonPath);
        // A bracket or a paren inside a quoted name is part of the name, not of the
        // selector, so the scan has to know when it is inside quotes. A backslash
        // escapes the next character, which is how a quote itself gets in.
        $quote = null;
        $match = array();
        while ($offset < $length && $bracesCount > 0 && $parenCount >= 0) {
            $c = $jsonPath[$offset];
            if ($quote !== null) {
                if ($c === Token::ESCAPE) {
                    $offset += 1;
                } else if ($c === $quote) {
                    $quote = null;
                }
            } else if ($c === Token::QUOTE || $c === Token::DOUBLE_QUOTE) {
                $quote = $c;
            } else if ($c === Token::EXPRESSION_BEGIN) {
                $parenCount += 1;
            } else if ($c === Token::EXPRESSION_END) {
                $parenCount -= 1;
            } else if ($c === Token::SELECTOR_BEGIN) {
                $bracesCount += 1;
            } else if ($c === Token::SELECTOR_END) {
                $bracesCount -= 1;
            }
            $offset += 1;
        }
        if ($bracesCount == 0 && $parenCount == 0) {
            $match = array(
                substr($jsonPath, $initialOffset + 1, $offset - $initialOffset - 2),
                substr($jsonPath, $offset - $initialOffset)
            );
            return 1;
        }
        $match = array();
        return 0;
    }

    /**
     * Splits a child name list on the commas that are not inside a quoted name.
     *
     * `'a,b'` is one name with a comma in it, not the union of `a` and `b`; splitting
     * with a plain explode() turned it into a union that matched nothing at all.
     */
    public static function splitList($contents)
    {
        $names = array();
        $current = '';
        $quote = null;
        $length = strlen($contents);
        for ($i = 0; $i < $length; $i += 1) {
            $c = $contents[$i];
            if ($quote !== null) {
                if ($c === Token::ESCAPE && $i + 1 < $length) {
                    $current .= $c . $contents[$i + 1];
                    $i += 1;
                    continue;
                }
                if ($c === $quote) {
                    $quote = null;
                }
            } else if ($c === Token::QUOTE || $c === Token::DOUBLE_QUOTE) {
                $quote = $c;
            } else if ($c === Token::COMMA) {
                $names[] = $current;
                $current = '';
                continue;
            }
            $current .= $c;
        }
        $names[] = $current;
        return $names;
    }

    /** The name a quoted child name stands for: quotes off, backslashes undone */
    public static function unquote($name)
    {
        $name = trim($name, " \t\n\r\0\x0B");
        $length = strlen($name);
        if ($length > 1
            && ($name[0] === Token::QUOTE || $name[0] === Token::DOUBLE_QUOTE)
            && $name[$length - 1] === $name[0]
        ) {
            $name = substr($name, 1, $length - 2);
            $name = preg_replace('/\\\\(.)/', '$1', $name);
        }
        return $name;
    }
}
