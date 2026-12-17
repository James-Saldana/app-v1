<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Support\ContactLog;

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
     * @return \Kite\View\View
     */
    public function show()
    {
        return view('contact', [
            'title' => 'Contact Us',
        ]);
    }

    /**
     * @param \App\Http\Requests\ContactRequest $request
     * @return \Kite\Http\RedirectResponse
     */
    public function store(ContactRequest $request)
    {
        $contact = $request->validated();
        $this->log->record($contact, 'web');

        return redirect()
            ->route('contact.show')
            ->with('status', 'Thanks, ' . $contact['name'] . '! Your message has been received.');
    }
}
