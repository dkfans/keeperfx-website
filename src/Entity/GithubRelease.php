<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Cache(usage: 'NONSTRICT_READ_WRITE')]
#[ORM\HasLifecycleCallbacks]
class GithubRelease
{
    #[ORM\Id]
    #[ORM\Column]
    #[ORM\GeneratedValue]
    private ?int $id = null;

    #[ORM\Column]
    private string $tag;

    #[ORM\Column]
    private string $name;

    #[ORM\Column(nullable: true)]
    private ?string $version = null;

    #[ORM\Column]
    private int $size_in_bytes;

    #[ORM\Column]
    private \DateTime $timestamp;

    #[ORM\Column]
    private string $download_url;

    #[ORM\Column]
    private bool $commits_handled = false;

    #[ORM\ManyToOne(targetEntity: NewsArticle::class)]
    #[ORM\Cache(usage: 'NONSTRICT_READ_WRITE')]
    private ?NewsArticle $linked_news_post = null;

    #[ORM\OneToMany(targetEntity: GitCommit::class, mappedBy: 'release', cascade: ['remove'])]
    #[ORM\Cache(usage: 'NONSTRICT_READ_WRITE')]
    private Collection $commits;

    #[ORM\OneToMany(targetEntity: ReleaseMirror::class, mappedBy: 'release', cascade: ['remove'])]
    #[ORM\Cache(usage: 'NONSTRICT_READ_WRITE')]
    private Collection $mirrors;

    public function __construct()
    {
        $this->commits = new ArrayCollection();
        $this->mirrors = new ArrayCollection();
    }

    /**
     * Get the value of id.
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Get the value of name.
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Set the value of name.
     */
    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    /**
     * Get the value of tag.
     */
    public function getTag(): string
    {
        return $this->tag;
    }

    /**
     * Set the value of tag.
     */
    public function setTag(string $tag): self
    {
        $this->tag = $tag;

        return $this;
    }

    /**
     * Get the value of timestamp.
     */
    public function getTimestamp(): \DateTime
    {
        return $this->timestamp;
    }

    /**
     * Set the value of timestamp.
     */
    public function setTimestamp(\DateTime $timestamp): self
    {
        $this->timestamp = $timestamp;

        return $this;
    }

    /**
     * Get the value of download_url.
     */
    public function getDownloadUrl(): string
    {
        return $this->download_url;
    }

    /**
     * Set the value of download_url.
     */
    public function setDownloadUrl(string $download_url): self
    {
        $this->download_url = $download_url;

        return $this;
    }

    /**
     * Get the value of size_in_bytes.
     */
    public function getSizeInBytes(): int
    {
        return $this->size_in_bytes;
    }

    /**
     * Set the value of size_in_bytes.
     */
    public function setSizeInBytes(int $size_in_bytes): self
    {
        $this->size_in_bytes = $size_in_bytes;

        return $this;
    }

    /**
     * Get the value of commits_handled.
     */
    public function getCommitsHandled(): bool
    {
        return $this->commits_handled;
    }

    /**
     * Set the value of commits_handled.
     */
    public function setCommitsHandled(bool $commits_handled): self
    {
        $this->commits_handled = $commits_handled;

        return $this;
    }

    /**
     * Get the value of commits.
     */
    public function getCommits(): Collection
    {
        return $this->commits;
    }

    /**
     * Get the value of linked_news_post.
     */
    public function getLinkedNewsPost(): ?NewsArticle
    {
        return $this->linked_news_post;
    }

    /**
     * Set the value of linked_news_post.
     */
    public function setLinkedNewsPost(?NewsArticle $linked_news_post): self
    {
        $this->linked_news_post = $linked_news_post;

        return $this;
    }

    /**
     * Get the value of version.
     */
    public function getVersion(): ?string
    {
        return $this->version;
    }

    /**
     * Set the value of version.
     */
    public function setVersion(?string $version): self
    {
        $this->version = $version;

        return $this;
    }

    /**
     * Get the value of mirrors.
     */
    public function getMirrors(): Collection
    {
        return $this->mirrors;
    }

    public function getVersionParts(): ?array
    {
        $version = $this->getVersion();

        if (\is_string($version) && \preg_match('/([0-9]+)\.([0-9]+)\.([0-9]+)/', $version, $matches)) {
            return [
                'major' => (int) $matches[1],
                'minor' => (int) $matches[2],
                'patch' => (int) $matches[3],
            ];
        }

        return null;
    }

    public function getVersionMajorMinor(): ?string
    {
        $version_parts = $this->getVersionParts();

        if ($version_parts) {
            return "{$version_parts['major']}.{$version_parts['minor']}";
        }

        return null;
    }
}
