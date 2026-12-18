<?php

namespace App\Exceptions;

use RuntimeException;

/*
 * The Micro programme's database cannot be read: its connection is not set up
 * on this host, or the server does not answer, or the view is not there. The
 * message is worded for the staff member who sees it on the incoming stories
 * page; the cause is in the log. The public site never reads the Micro, so it
 * is not affected.
 */
class MicroUnavailable extends RuntimeException {}
