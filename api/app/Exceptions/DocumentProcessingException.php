<?php

namespace App\Exceptions;

use RuntimeException;

/** A problem with the document itself; its message is safe to show to users. */
class DocumentProcessingException extends RuntimeException {}
