<?php

$root = dirname(__DIR__, 2);

/** Inspected component files with Blade comments stripped (comments include public usage examples). */
$componentSources = function () use ($root): array {
    $sources = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/resources/components')) as $file) {
        if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
            $sources[$file->getPathname()] = preg_replace('/\{\{--.*?--\}\}/s', '', file_get_contents($file->getPathname()));
        }
    }

    $sources[$root.'/resources/views/pagination.blade.php'] = preg_replace(
        '/\{\{--.*?--\}\}/s', '', file_get_contents($root.'/resources/views/pagination.blade.php')
    );

    return $sources;
};

it('never references sibling components through public names', function () use ($componentSources) {
    foreach ($componentSources() as $path => $source) {
        expect(preg_match('~</?x-(ui|forms|layouts)\.~', $source))
            ->toBe(0, basename($path).' references a sibling component by its public name; use <x-mavix-ui::ui.icon> or similar instead.');
    }
});

it('uses twClass instead of class on attribute bags', function () use ($componentSources) {
    foreach ($componentSources() as $path => $source) {
        expect(preg_match('/->class\(/', $source))
            ->toBe(0, basename($path).' uses ->class(; use ->twClass( so class conflict resolution applies.');
    }
});

it('keeps component names unique across groups so flat prefixed names never collide', function () use ($root) {
    $names = [];

    foreach (['ui', 'forms', 'layouts'] as $group) {
        foreach (glob("{$root}/resources/components/{$group}/*.blade.php") as $file) {
            $names[] = basename($file, '.blade.php');
        }
    }

    expect($names)->not->toBeEmpty()
        ->and(array_diff_assoc($names, array_unique($names)))->toBe([]);
});

it('documents every component in a leading comment', function () use ($root) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/resources/components')) as $file) {
        if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
            expect(str_starts_with(ltrim(file_get_contents($file->getPathname())), '{{--'))
                ->toBeTrue($file->getFilename().' must start with a documentation comment ({{-- --}}).');
        }
    }
});

it('publishes the auth pages and the dashboard example', function () use ($root) {
    $auth = Illuminate\Support\ServiceProvider::pathsToPublish(MavixUi\MavixUiServiceProvider::class, 'mavix-ui-auth');
    $dashboard = Illuminate\Support\ServiceProvider::pathsToPublish(MavixUi\MavixUiServiceProvider::class, 'mavix-ui-dashboard');

    expect($auth)->toHaveCount(4)->and($dashboard)->toHaveCount(1);

    foreach ([...array_keys($auth), ...array_keys($dashboard)] as $source) {
        expect(file_exists($source))->toBeTrue("Source file does not exist: {$source}");
    }
});
