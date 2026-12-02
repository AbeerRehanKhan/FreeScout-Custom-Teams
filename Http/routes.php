<?php

Route::group([
    'middleware' => ['web', 'auth'],
    'prefix'     => 'manage/custom-teams',
    'namespace'  => 'Modules\CustomTeams\Http\Controllers'
], function () {
    Route::get('/', 'CustomTeamsController@index')->name('customteams.index');
    Route::post('/save', 'CustomTeamsController@save')->name('customteams.save');
});
