<?php

class Migration_Second
{
    public function up(): void
    {
        Trace::$steps[] = 'second';
    }
}
