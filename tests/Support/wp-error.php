<?php

declare(strict_types=1);

if (!class_exists('WP_Error')) {
    // phpcs:disable SymPress.Namespaces.Psr4.InvalidPSR4,Squiz.Classes.ValidClassName.NotCamelCaps,PSR1.Classes.ClassDeclaration.MissingNamespace,PSR1.Methods.CamelCapsMethodName.NotCamelCaps,Squiz.Classes.ClassDeclaration.SpaceBeforeKeyword
    class WP_Error
    {
        public function __construct(
            private readonly string $code,
            private readonly string $message,
            private readonly mixed $data = null,
        ) {
        }

        public function get_error_code(): string
        {
            return $this->code;
        }

        public function get_error_message(): string
        {
            return $this->message;
        }

        public function get_error_data(): mixed
        {
            return $this->data;
        }
    }
    // phpcs:enable
}
