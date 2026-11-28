<?php

namespace PechPal\Interfaces;

/** Klant, pechverhelper en admin hebben allemaal een naam */
interface iPerson
{
    public function getFirstname(): string;
    public function getLastname(): string;
    public function getFullName(): string;
}
