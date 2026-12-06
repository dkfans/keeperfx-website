<?php

namespace App\Entity;

use App\Enum\UserRole;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Cache(usage: 'NONSTRICT_READ_WRITE')]
#[ORM\HasLifecycleCallbacks]
class User
{
    #[ORM\Id]
    #[ORM\Column]
    #[ORM\GeneratedValue]
    private int $id;

    #[ORM\Column]
    private string $username;

    #[ORM\Column(nullable: true)]
    private ?string $password;

    #[ORM\Column(nullable: true)]
    private ?string $email = null;

    #[ORM\Column]
    private bool $email_verified = false;

    #[ORM\Column(nullable: true)]
    private ?string $avatar = null;

    #[ORM\Column(nullable: true)]
    private ?string $avatar_small = null;

    #[ORM\Column(type: 'integer', enumType: UserRole::class)]
    private UserRole $role = UserRole::User;

    #[ORM\Column(nullable: true)]
    private ?string $country = null;

    #[ORM\OneToOne(targetEntity: UserBio::class, mappedBy: 'user')]
    private ?UserBio $bio = null;

    #[ORM\Column(nullable: true)]
    private ?string $cdn = null;

    #[ORM\OneToOne(targetEntity: UserEmailVerification::class, mappedBy: 'user')]
    private ?UserEmailVerification $email_verification = null;

    #[ORM\Column]
    private string $theme = 'default';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $moderator_note = null;

    #[ORM\Column]
    private \DateTime $created_timestamp;

    #[ORM\OneToMany(targetEntity: NewsArticle::class, mappedBy: 'author', cascade: ['remove'])]
    private Collection $news_articles;

    #[ORM\OneToMany(targetEntity: UserOAuthToken::class, mappedBy: 'user', cascade: ['remove'])]
    private Collection $connection_tokens;

    #[ORM\OneToMany(targetEntity: UserCookieToken::class, mappedBy: 'user', cascade: ['remove'])]
    private Collection $cookie_tokens;

    #[ORM\OneToMany(targetEntity: UserPasswordResetToken::class, mappedBy: 'user', cascade: ['remove'])]
    private Collection $password_reset_tokens;

    #[ORM\OneToMany(targetEntity: UserNotification::class, mappedBy: 'user', cascade: ['remove'])]
    private Collection $notifications;

    #[ORM\OneToMany(targetEntity: UserNotificationSetting::class, mappedBy: 'user', cascade: ['remove'])]
    private Collection $notification_settings;

    #[ORM\OneToMany(targetEntity: UserAward::class, mappedBy: 'user', cascade: ['remove'])]
    #[ORM\OrderBy(['weight' => 'ASC'])]
    #[ORM\Cache(usage: 'NONSTRICT_READ_WRITE')]
    private Collection $awards;

    #[ORM\OneToMany(targetEntity: WorkshopItem::class, mappedBy: 'submitter', cascade: ['remove'])]
    #[ORM\Cache(usage: 'NONSTRICT_READ_WRITE')]
    private Collection $workshop_items;

    #[ORM\OneToMany(targetEntity: WorkshopComment::class, mappedBy: 'user', cascade: ['remove'])]
    private Collection $workshop_comments;

    #[ORM\OneToMany(targetEntity: WorkshopCommentReport::class, mappedBy: 'user', cascade: ['remove'])]
    private Collection $workshop_comment_reports;

    #[ORM\OneToMany(targetEntity: WorkshopRating::class, mappedBy: 'user', cascade: ['remove'])]
    private Collection $workshop_ratings;

    #[ORM\OneToMany(targetEntity: WorkshopDifficultyRating::class, mappedBy: 'user', cascade: ['remove'])]
    private Collection $workshop_difficulty_ratings;

    #[ORM\OneToMany(targetEntity: UserIpLog::class, mappedBy: 'user', cascade: ['remove'])]
    #[ORM\OrderBy(['last_seen_timestamp' => 'DESC'])]
    private Collection $ip_logs;

    #[ORM\OneToMany(targetEntity: UserLog::class, mappedBy: 'user', cascade: ['remove'])]
    #[ORM\OrderBy(['timestamp' => 'DESC'])]
    private Collection $user_logs;

    public function __construct()
    {
        $this->news_articles               = new ArrayCollection();
        $this->connection_tokens           = new ArrayCollection();
        $this->cookie_tokens               = new ArrayCollection();
        $this->password_reset_tokens       = new ArrayCollection();
        $this->notifications               = new ArrayCollection();
        $this->notification_settings       = new ArrayCollection();
        $this->awards                      = new ArrayCollection();
        $this->workshop_items              = new ArrayCollection();
        $this->workshop_comments           = new ArrayCollection();
        $this->workshop_comment_reports    = new ArrayCollection();
        $this->workshop_ratings            = new ArrayCollection();
        $this->workshop_difficulty_ratings = new ArrayCollection();
        $this->ip_logs                     = new ArrayCollection();
        $this->user_logs                   = new ArrayCollection();
    }

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->created_timestamp = new \DateTime('now');
    }

    /**
     * Get the value of id.
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * Get the value of username.
     */
    public function getUsername(): string
    {
        return $this->username;
    }

    /**
     * Set the value of username.
     */
    public function setUsername(string $username): self
    {
        $this->username = $username;

        return $this;
    }

    /**
     * Get the value of password.
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    /**
     * Set the value of password.
     */
    public function setPassword(?string $password): self
    {
        // NULL password
        if ($password === null) {
            $this->password = null;

            return $this;
        }

        // Hash password
        $this->password = \password_hash(
            $password,
            $_ENV['APP_PASSWORD_HASH'],
            [
                // BCRYPT
                'cost' => $_ENV['APP_PASSWORD_HASH_BCRYPT_COST'],
                // Argon2
                'memory_cost' => $_ENV['APP_PASSWORD_HASH_ARGON2_MAX_MEMORY_COST'],
                'time_cost'   => $_ENV['APP_PASSWORD_HASH_ARGON2_MAX_TIME_COST'],
                'threads'     => $_ENV['APP_PASSWORD_HASH_ARGON2_THREADS'],
            ],
        );

        return $this;
    }

    /**
     * Get the value of email.
     */
    public function getEmail(): ?string
    {
        return $this->email;
    }

    /**
     * Set the value of email.
     */
    public function setEmail(?string $email): self
    {
        // Empty email addresses should become NULL
        if (empty($email)) {
            $email = null;
        }

        $this->email = $email;

        return $this;
    }

    /**
     * Get the value of email_verified.
     */
    public function isEmailVerified(): bool
    {
        return $this->email_verified;
    }

    /**
     * Set the value of email_verified.
     */
    public function setEmailVerified(bool $email_verified): self
    {
        $this->email_verified = $email_verified;

        if ($email_verified == false) {
            $this->setEmailVerification(null);
        }

        return $this;
    }

    /**
     * Get the value of avatar.
     */
    public function getAvatar(): ?string
    {
        return $this->avatar;
    }

    /**
     * Set the value of avatar.
     */
    public function setAvatar(?string $avatar): self
    {
        $this->avatar = $avatar;

        return $this;
    }

    /**
     * Get the value of role.
     */
    public function getRole(): UserRole
    {
        return $this->role;
    }

    /**
     * Set the value of role.
     */
    public function setRole(UserRole $role): self
    {
        $this->role = $role;

        return $this;
    }

    /**
     * Get the value of created_timestamp.
     */
    public function getCreatedTimestamp(): \DateTime
    {
        return $this->created_timestamp;
    }

    /**
     * Set the value of created_timestamp.
     */
    public function setCreatedTimestamp(\DateTime $created_timestamp): self
    {
        $this->created_timestamp = $created_timestamp;

        return $this;
    }

    /**
     * Get the value of news_articles.
     */
    public function getNewsArticles(): Collection
    {
        return $this->news_articles;
    }

    /**
     * Get the value of connection_tokens.
     */
    public function getConnectionTokens(): Collection
    {
        return $this->connection_tokens;
    }

    /**
     * Get the value of cookie_tokens.
     */
    public function getCookieTokens(): Collection
    {
        return $this->cookie_tokens;
    }

    /**
     * Get the value of notifications.
     */
    public function getNotifications(): Collection
    {
        return $this->notifications;
    }

    /**
     * Get the value of notification_settings.
     */
    public function getNotificationSettings(): Collection
    {
        return $this->notification_settings;
    }

    /**
     * Get the value of awards.
     */
    public function getAwards(): Collection
    {
        return $this->awards;
    }

    /**
     * Get the value of workshop_items.
     */
    public function getWorkshopItems(): Collection
    {
        return $this->workshop_items;
    }

    /**
     * Get the value of workshop_comments.
     */
    public function getWorkshopComments(): Collection
    {
        return $this->workshop_comments;
    }

    /**
     * Get the value of workshop_ratings.
     */
    public function getWorkshopRatings(): Collection
    {
        return $this->workshop_ratings;
    }

    /**
     * Get the value of workshop_difficulty_ratings.
     */
    public function getWorkshopDifficultyRatings(): Collection
    {
        return $this->workshop_difficulty_ratings;
    }

    /**
     * Get the IP logs.
     */
    public function getIpLogs(): Collection
    {
        return $this->ip_logs;
    }

    /**
     * Get the user logs.
     */
    public function getLogs(): Collection
    {
        return $this->user_logs;
    }

    /**
     * Get the value of avatar_small.
     */
    public function getAvatarSmall(): ?string
    {
        return $this->avatar_small;
    }

    /**
     * Set the value of avatar_small.
     */
    public function setAvatarSmall(?string $avatar_small): self
    {
        $this->avatar_small = $avatar_small;

        return $this;
    }

    /**
     * Get the value of country.
     */
    public function getCountry(): ?string
    {
        return $this->country;
    }

    /**
     * Set the value of country.
     */
    public function setCountry(?string $country): self
    {
        $this->country = $country;

        return $this;
    }

    /**
     * Get the value of bio.
     */
    public function getBio(): ?UserBio
    {
        return $this->bio;
    }

    /**
     * Set the value of bio.
     */
    public function setBio(?UserBio $bio): self
    {
        $this->bio = $bio;

        return $this;
    }

    /**
     * Get the value of password_reset_tokens.
     */
    public function getPasswordResetTokens(): Collection
    {
        return $this->password_reset_tokens;
    }

    /**
     * Get the value of email_verification.
     */
    public function getEmailVerification(): ?UserEmailVerification
    {
        return $this->email_verification;
    }

    /**
     * Set the value of email_verification.
     */
    public function setEmailVerification(?UserEmailVerification $email_verification): self
    {
        $this->email_verification = $email_verification;

        return $this;
    }

    /**
     * Get the value of theme.
     */
    public function getTheme(): string
    {
        return $this->theme;
    }

    /**
     * Set the value of theme.
     */
    public function setTheme(string $theme): self
    {
        $this->theme = $theme;

        return $this;
    }

    /**
     * Get the value of workshop_comment_reports.
     */
    public function getWorkshopCommentReports(): Collection
    {
        return $this->workshop_comment_reports;
    }

    /**
     * Get the value of cdn.
     */
    public function getCdn(): ?string
    {
        return $this->cdn;
    }

    /**
     * Set the value of cdn.
     */
    public function setCdn(?string $cdn): self
    {
        $this->cdn = $cdn;

        return $this;
    }

    /**
     * Get the value of moderator_note_hidden.
     */
    public function getModeratorNote(): ?string
    {
        return $this->moderator_note;
    }

    /**
     * Set the value of moderator_note_hidden.
     */
    public function setModeratorNote(?string $moderator_note): self
    {
        $this->moderator_note = $moderator_note;

        return $this;
    }
}
