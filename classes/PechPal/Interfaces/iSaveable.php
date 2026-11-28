<?php

namespace PechPal\Interfaces;

/** Klassen die zichzelf in de database kunnen opslaan */
interface iSaveable
{
    public function getId(): ?int;
    public function save(): void;
}
