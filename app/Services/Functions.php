<?php

/** @param array<string, mixed> $data */
function view(string $filePath, array $data = []): mixed
{
    $path = str_replace('\\', DIRECTORY_SEPARATOR, $filePath);
    $path = str_replace('.', DIRECTORY_SEPARATOR, $path);
    $file = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'resources/views'.DIRECTORY_SEPARATOR.$path.'.php';

    if (file_exists($file)) {
        extract($data);

        return require $file;
    }

    throw new Exception('Page not found'.$file);
}

function addPage(string $file): void
{
    include_once dirname(__DIR__, 2).'/resources/views/'.$file;
}

function redirect(string $url): never
{
    header("Location: $url");
    exit();
}
