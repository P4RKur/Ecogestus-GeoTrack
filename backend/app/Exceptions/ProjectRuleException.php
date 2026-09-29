<?php

namespace App\Exceptions;

use DomainException;

/** Regra de negócio violada; a mensagem é mostrada ao administrador tal como está. */
class ProjectRuleException extends DomainException {}
