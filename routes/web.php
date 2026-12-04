<?php

use App\Http\Controllers\DemoEnquiryController;
use Illuminate\Support\Facades\Route;

Route::post('/demo-enquiry', [DemoEnquiryController::class, 'store'])
    ->name('pincer.demo-enquiry');
