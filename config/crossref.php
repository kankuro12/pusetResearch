<?php

return [
    'mode' => env('CROSSREF_MODE', 'sandbox'), // sandbox or production
    'username' => env('CROSSREF_USERNAME'),
    'password' => env('CROSSREF_PASSWORD'),
    'depositor_name' => env('CROSSREF_DEPOSITOR_NAME'),
    'depositor_email' => env('CROSSREF_DEPOSITOR_EMAIL'),
    'doi_prefix' => env('CROSSREF_DOI_PREFIX'),
];
