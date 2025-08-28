<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Class Namespace
    |--------------------------------------------------------------------------
    |
    | This value sets the root namespace for your Livewire component classes.
    | It will automatically be added to the default `app/Livewire` path.
    |
    */

    'class_namespace' => 'App\\\\Livewire',

    /*
    |--------------------------------------------------------------------------
    | View Path
    |--------------------------------------------------------------------------
    |
    | This is the path where Livewire will look for your component views. If
    | you want to store them elsewhere you can modify this config.
    |
    */

    'view_path' => resource_path('views/livewire'),

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    |
    | Livewire automatically uses this layout when rendering components that
    | do not specify a layout using ->layout('path.to.layout').
    |
    */

    'layout' => 'components.layouts.app',

    /*
    |--------------------------------------------------------------------------
    | Temporary File Upload Configuration
    |--------------------------------------------------------------------------
    |
    | Livewire handles file uploads by storing them in a temporary directory
    | before the component saves them permanently. You can modify those
    | temporary file upload settings here.
    |
    */

    'temporary_file_upload' => [
        'disk' => env('FILESYSTEM_DISK', 'local'),
        'rules' => [
            'image' => ['required', 'image', 'max:10240'], // 10MB
            'file' => ['required', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ],
        'directory' => 'livewire-tmp',
        'middleware' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Manifest File Path
    |--------------------------------------------------------------------------
    |
    | Livewire stores some meta information in a manifest file so that it
    | can detect changes to components without rebuilding your app.
    |
    */

    'manifest_path' => storage_path('framework/livewire-manifest.json'),

];


