<?php

namespace PechPal\Traits;

/** Voornaam + achternaam, gedeeld door Customer, Mechanic en Admin */
trait HasName
{
    protected string $firstname = "";
    protected string $lastname = "";

    public function getFirstname(): string
    {
        return $this->firstname;
    }

    public function setFirstname(string $firstname): self
    {
        $this->firstname = $this->checkName($firstname, "voornaam");
        return $this;
    }

    public function getLastname(): string
    {
        return $this->lastname;
    }

    public function setLastname(string $lastname): self
    {
        $this->lastname = $this->checkName($lastname, "achternaam");
        return $this;
    }

    public function getFullName(): string
    {
        return $this->firstname . " " . $this->lastname;
    }

    /** Eerste letter van voornaam en achternaam, in hoofdletters: "Lars Bouvier" -> "LB" (voor het rondje op het profiel) */
    public function getInitials(): string
    {
        return self::initialsOf($this->firstname, $this->lastname);
    }

    /** Zelfde als getInitials(), voor als je enkel de namen hebt en geen object (bv. een rij uit een overzicht) */
    public static function initialsOf(string $firstname, string $lastname): string
    {
        return mb_strtoupper(mb_substr($firstname, 0, 1) . mb_substr($lastname, 0, 1));
    }

    /**
     * Controleert een naam en geeft ze opgekuist terug.
     * Toegelaten: letters (ook é, ü, ç ...), spaties, koppeltekens en apostrofs. Maximaal 100 tekens.
     */
    private function checkName(string $name, string $field): string
    {
        $name = trim($name);
        if ($name === "") {
            throw new \Exception("Vul je $field in.");
        }
        if (mb_strlen($name) > 100) {
            throw new \Exception("Je $field mag maximaal 100 tekens hebben.");
        }
        if (!preg_match("/^[\p{L}][\p{L} '’\-]*$/u", $name)) {
            throw new \Exception("Je $field mag enkel letters, spaties, - en ' bevatten.");
        }
        return $name;
    }
}
