<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Generators\Services\ImageServiceV2;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    // use \Laravel\Sanctum\HasApiTokens;
    use HasFactory, HasRoles, Notifiable, Concerns\RecordsActivity;

    /**
     * The attributes that are mass assignable.
     *
     * @var string[]
     */
    protected $fillable = [
        'name',
        'nip',
        'pangkat_golongan',
        'jabatan',
        'unit_organisasi',
        'instansi',
        'email',
        'phone',
        'password',
        'avatar',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
        'google_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime:Y-m-d H:i',
            'profile_confirmed_at' => 'datetime',
            'created_at' => 'datetime:Y-m-d H:i',
            'updated_at' => 'datetime:Y-m-d H:i',
        ];
    }

    public const TIPE_INTERNAL = 'internal';

    public const TIPE_EKSTERNAL = 'eksternal';

    public const TIPE_LABELS = [self::TIPE_INTERNAL => 'Internal', self::TIPE_EKSTERNAL => 'Eksternal'];

    public function isEksternal(): bool
    {
        return $this->tipe_peserta === self::TIPE_EKSTERNAL;
    }

    public function tipePesertaLabel(): string
    {
        return self::TIPE_LABELS[$this->tipe_peserta] ?? self::TIPE_LABELS[self::TIPE_INTERNAL];
    }

    /**
     * Kolom profil yang wajib terisi, sesuai tipe peserta.
     *
     * @return array<string, string> kolom => label
     */
    public function requiredProfileFields(): array
    {
        return $this->isEksternal()
            ? ['name' => 'Nama lengkap', 'email' => 'Email', 'phone' => 'Nomor WhatsApp', 'instansi' => 'Instansi', 'jabatan' => 'Jabatan']
            : ['name' => 'Nama lengkap', 'email' => 'Email', 'phone' => 'Nomor WhatsApp', 'nip' => 'NIP', 'pangkat_golongan' => 'Pangkat/golongan', 'jabatan' => 'Jabatan', 'unit_organisasi' => 'Unit organisasi'];
    }

    /** @return array<string, string> */
    public function missingProfileFields(): array
    {
        return array_filter($this->requiredProfileFields(), fn ($label, $field) => blank($this->{$field}), ARRAY_FILTER_USE_BOTH);
    }

    /**
     * Peserta wajib memperbarui profil sebelum beraktivitas bila belum pernah mengonfirmasi
     * datanya (login pertama) atau masih ada data wajib yang kosong.
     */
    public function needsProfileUpdate(): bool
    {
        if (! $this->hasRole('peserta')) {
            return false;
        }

        return $this->profile_confirmed_at === null || $this->missingProfileFields() !== [];
    }

    public function courseEnrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    public function lessonCompletions(): HasMany
    {
        return $this->hasMany(LessonCompletion::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    /**
     * Accessor for the 'avatar' attribute.
     */
    protected function avatar(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): string => $this->getAvatarUrl(value: $value)
        );
    }

    /**
     * Returns the URL of an 'avatar'.
     *
     * If the avatar does not exist, it returns a placeholder avatar.
     * If the avatar exists, it returns a temporary URL to the avatar on the local disk,
     * or a publicly accessible URL to the avatar on the S3 or public disk.
     * If the disk is neither local, S3, nor public, it returns a publicly accessible URL to the avatar on the local disk.
     */
    private function getAvatarUrl(?string $value): string
    {
        $path = 'avatars';
        $imageService = new ImageServiceV2;
        $disk = $imageService->setDiskName(disk: 'storage.public');

        if (! $value) {
            return asset('backend/assets/images/faces/2.jpg');
        }

        return match (true) {
            $imageService->isPrivateS3(disk: $disk) || $disk === 'local' => $imageService->getTemporaryUrl(disk: $disk, image: "$path/$value"),
            in_array(needle: $disk, haystack: ['s3', 'public']) => $imageService->getStoragePublicUrl(disk: $disk, image: "$path/$value"),
            default => $imageService->getPublicAssetUrl(image: "$path/$value"),
        };
    }
}
