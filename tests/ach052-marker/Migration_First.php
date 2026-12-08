<?php

class Migration_First
{
    public function up(): void
    {
        Trace::$steps[] = 'first';
    }
}
