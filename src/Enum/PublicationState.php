<?php

namespace Wexample\SymfonyContent\Enum;

/**
 * Where a publishable entity stands at a given moment. Never stored: read
 * from its publication date, so that what is scheduled becomes published by
 * the clock alone, with no task to run.
 */
enum PublicationState: string
{
    /** No date: nobody reads it but those who write it. */
    case Draft = 'draft';

    /** A date to come: written, waiting for its hour. */
    case Scheduled = 'scheduled';

    /** A date reached: everybody reads it. */
    case Published = 'published';
}
