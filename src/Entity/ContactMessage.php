<?php

// Entité ContactMessage : représente un message envoyé via le formulaire de contact.
namespace App\Entity;

use App\Repository\ContactMessageRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ContactMessageRepository::class)]
class ContactMessage
{
    // Identifiant unique du message (clé primaire).
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Utilisateur ayant envoyé le message (relation ManyToOne).
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    // Sujet du message (160 caractères max).
    #[ORM\Column(length: 160)]
    private ?string $subject = null;

    // Contenu principal du message.
    #[ORM\Column(type: 'text')]
    private ?string $message = null;

    // Statut de traitement du message (ex: received, answered, closed).
    #[ORM\Column(length: 30)]
    private string $status = 'received';

    // Réponse éventuelle de l’équipe support/admin.
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $responseMessage = null;

    // Date de création du message.
    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    // Initialise automatiquement la date de création.
    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    // Retourne l'identifiant.
    public function getId(): ?int
    {
        return $this->id;
    }

    // Retourne l'utilisateur lié au message.
    public function getUser(): ?User
    {
        return $this->user;
    }

    // Définit l'utilisateur lié au message.
    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    // Retourne le sujet.
    public function getSubject(): ?string
    {
        return $this->subject;
    }

    // Définit le sujet.
    public function setSubject(string $subject): static
    {
        $this->subject = $subject;

        return $this;
    }

    // Retourne le contenu du message.
    public function getMessage(): ?string
    {
        return $this->message;
    }

    // Définit le contenu du message.
    public function setMessage(string $message): static
    {
        $this->message = $message;

        return $this;
    }

    // Retourne le statut actuel.
    public function getStatus(): string
    {
        return $this->status;
    }

    // Définit le statut actuel.
    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    // Retourne la réponse support (si présente).
    public function getResponseMessage(): ?string
    {
        return $this->responseMessage;
    }

    // Définit la réponse support.
    public function setResponseMessage(?string $responseMessage): static
    {
        $this->responseMessage = $responseMessage;

        return $this;
    }

    // Retourne la date de création.
    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
