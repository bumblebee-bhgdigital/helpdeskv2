<?php

/**
 * Statische Prüfung gegen die Fehler, die einen Deploy abbrechen können.
 * Braucht keine Abhängigkeiten: php tests/check.php
 */
$root = dirname(__DIR__);
$errors = [];

$files = function (string $dir) use ($root): array {
    $out = [];
    if (! is_dir("$root/$dir")) {
        return $out;
    }
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$dir", FilesystemIterator::SKIP_DOTS)) as $f) {
        if ($f->getExtension() === 'php') {
            $out[] = str_replace('\\', '/', $f->getPathname());
        }
    }
    return $out;
};

// 1) Kein Bezug mehr auf das alte Modul (Klassen, Tabellen, Routen, Env)
foreach (['src', 'config', 'routes', 'database', 'resources'] as $dir) {
    foreach ($files($dir) as $file) {
        if (preg_match('/helpdesk/i', basename($file) . file_get_contents($file))) {
            $errors[] = "Alter Name 'helpdesk' in $file";
        }
    }
}

// 2) Namespace und Klassenname passen zum Dateipfad (sonst doppelte oder fehlende Klassen)
foreach ($files('src') as $file) {
    $code = file_get_contents($file);
    $path = substr($file, strlen(str_replace('\\', '/', $root) . '/src/'), -4);
    $sub = dirname($path) === '.' ? '' : '\\' . str_replace('/', '\\', dirname($path));
    if (! str_contains($code, "namespace Platform\\Servicepoint$sub;")) {
        $errors[] = "Falscher Namespace in $file";
    }
    if (! preg_match('/^(?:(?:abstract|final|readonly) )*(?:class|interface|trait|enum) ' . basename($path) . '\b/m', $code)) {
        $errors[] = "Klassenname passt nicht zum Dateinamen: $file";
    }
}

// 3) Importierte eigene Klassen existieren
foreach (array_merge($files('src'), $files('config'), $files('routes')) as $file) {
    preg_match_all('/\\\\?Platform\\\\Servicepoint\\\\([A-Z][A-Za-z\\\\]+[A-Za-z])(?=\s*(?:;|::| as |\(|,|\)))/', preg_replace('/namespace [^;]+;/', '', php_strip_whitespace($file)), $m);
    foreach (array_unique($m[1]) as $class) {
        if (! is_file("$root/src/" . str_replace('\\', '/', $class) . '.php')) {
            $errors[] = "Klasse Platform\\Servicepoint\\$class fehlt (verwendet in $file)";
        }
    }
}

// 4) Models nennen ihre Tabelle ausdrücklich
foreach ($files('src/Models') as $file) {
    if (! preg_match('/\$table = \'servicepoint_[a-z_]+\'/', file_get_contents($file))) {
        $errors[] = "Model ohne servicepoint-Tabelle: $file";
    }
}

// 5) Migrationen: nur eigene Tabellen, Fremdschlüssel datenbankweit eindeutig, MySQL-Grenze von 64 Zeichen
$foreign = [];
foreach ($files('database/migrations') as $file) {
    $code = file_get_contents($file);
    preg_match_all('/Schema::(?:create|table|dropIfExists)\(\s*\'([^\']+)\'/', $code, $m);
    foreach ($m[1] as $table) {
        if (! str_starts_with($table, 'servicepoint_')) {
            $errors[] = "Migration ändert fremde Tabelle $table: $file";
        }
    }
    if (preg_match('/->constrained\(|->foreign\(\s*(?:\'[^\']+\'|\[[^\]]+\])\s*\)/', $code)) {
        $errors[] = "Fremdschlüssel ohne ausdrücklichen Namen: $file";
    }
    if (preg_match('/->(?:index|unique)\(\s*(?:(?:\'[^\']+\'|\[[^\]]+\])\s*)?\)/', $code)) {
        $errors[] = "Index ohne ausdrücklichen Namen: $file";
    }
    preg_match_all('/->(index|unique|foreign)\(\s*(?:\'[^\']+\'|\[[^\]]+\])\s*,\s*\'([^\']+)\'/', $code, $m, PREG_SET_ORDER);
    foreach ($m as [, $type, $name]) {
        if (strlen($name) > 64) {
            $errors[] = 'Name zu lang (' . strlen($name) . "): $name in $file";
        }
        if ($type === 'foreign') {
            if (! preg_match('/^(sp|servicepoint)_/', $name)) {
                $errors[] = "Fremdschlüssel $name braucht das Präfix sp_ oder servicepoint_: $file";
            }
            if (isset($foreign[$name])) {
                $errors[] = "Fremdschlüssel $name ist doppelt: $file";
            }
            $foreign[$name] = true;
        }
    }
}

if ($errors) {
    fwrite(STDERR, implode("\n", array_unique($errors)) . "\n");
    exit(1);
}
echo "Alle Prüfungen bestanden.\n";
