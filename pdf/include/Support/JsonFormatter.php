<?php

function customJsonEncode($data, int $indent = 0): string
{
    $sp = str_repeat('  ', $indent);
    $sp2 = str_repeat('  ', $indent + 1);

    if (is_null($data)) return 'null';
    if (is_bool($data)) return $data ? 'true' : 'false';
    if (is_int($data)) return (string)$data;

    if (is_float($data)) {
        $s = sprintf('%.10f', $data);
        $s = rtrim($s, '0');
        $s = rtrim($s, '.');
        return $s;
    }

    if (is_string($data)) {
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    if (is_array($data)) {
        $isList = array_keys($data) === range(0, count($data) - 1);
        if (empty($data)) return $isList ? '[]' : '{}';

        $items = [];
        foreach ($data as $k => $v) {
            $val = customJsonEncode($v, $indent + 1);
            if ($isList) {
                $items[] = $sp2 . $val;
            } else {
                $key = json_encode((string)$k, JSON_UNESCAPED_UNICODE);
                $items[] = $sp2 . $key . ': ' . $val;
            }
        }

        return $isList
            ? "[\n" . implode(",\n", $items) . "\n" . $sp . "]"
            : "{\n" . implode(",\n", $items) . "\n" . $sp . "}";
    }

    return 'null';
}
