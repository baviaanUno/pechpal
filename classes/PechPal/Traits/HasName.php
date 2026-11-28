<?php

namespace PechPal\Traits;

/** Voornaam + achternaam, gedeeld door Customer, Pechverhelper en Admin */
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
        $firstname = trim($firstname);
        if ($firstname === "" || mb_strlen($firstname) > 100) {
            throw new \Exception("Vul je voornaam in.");
        }
        $this->firstname = $firstname;
        return $this;
    }

    public function getLastname(): string
    {
        return $this->lastname;
    }

    public function setLastname(string $lastname): self
    {
        $lastname = trim($lastname);
        if ($lastname === "" || mb_strlen($lastname) > 100) {
            throw new \Exception("Vul je achternaam in.");
        }
        $this->lastname = $lastname;
        return $this;
    }

    public function getFullName(): string
    {
        return $this->firstname . " " . $this->lastname;
    }
}
