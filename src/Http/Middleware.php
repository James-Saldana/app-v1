<?php

namespace Kite\Http;

interface Middleware
{
    /**
     * @param \Kite\Http\Request $request
     * @param callable $next
     * @return \Kite\Http\Response|mixed
     */
    public function handle(Request $request, callable $next);
}
