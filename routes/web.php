<?php

use App\Http\Controllers\DemoEnquiryController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', SitemapController::class)->name('pincer.sitemap');

Route::post('/demo-enquiry', [DemoEnquiryController::class, 'store'])
    ->name('pincer.demo-enquiry');
