<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ContactRequest;
use App\Support\ContactLog;
use Kite\Http\Response;

class ContactController
{
    /**
     * @var \App\Support\ContactLog
     */
    protected $log;

    public function __construct(ContactLog $log)
    {
        $this->log = $log;
    }

    /**
     * @param \App\Http\Requests\ContactRequest $request
     * @return \Kite\Http\Response
     */
    public function store(ContactRequest $request)
    {
        $contact = $request->validated();
        $this->log->record($contact, 'api');

        return Response::json([
            'message' => 'Contact message received.',
            'data' => $contact,
        ], 201);
    }
}
