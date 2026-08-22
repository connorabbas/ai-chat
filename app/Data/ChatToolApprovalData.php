<?php

namespace App\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[LiteralTypeScriptType('{ id: string, approved: boolean }')]
class ChatToolApprovalData extends Data
{
    public function __construct(
        public string $id,
        public bool $approved,
    ) {
    }
}
