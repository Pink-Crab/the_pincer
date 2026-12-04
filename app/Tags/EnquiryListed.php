<?php

namespace App\Tags;

use App\Support\LocalEnquiry;
use Statamic\Tags\Tags;

/** Wraps markup that links to the enquiry page, so it is left out wherever that page answers 404. */
class EnquiryListed extends Tags
{
    public function index(): string
    {
        return LocalEnquiry::listed() ? (string) $this->parse() : '';
    }
}
