<?php

namespace App\Http\Controllers;

use App\Models\PortfolioProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class PortfolioLogoController extends Controller
{
    public function show(): BinaryFileResponse
    {
        $logo = PortfolioProfile::find(PortfolioProfile::SINGLETON_ID)?->logoPath();
        abort_if($logo === null, 404);

        $path = Storage::disk('local')->path($logo);
        abort_unless(is_file($path), 404);

        return new BinaryFileResponse($path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], public: false);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var UploadedFile $logo */
        $logo = $request->validate([
            'logo' => ['bail', 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=1,min_height=1'],
        ], attributes: ['logo' => __('admin.logo_file')])['logo'];

        $disk = Storage::disk('local');
        $path = $logo->store('portfolio/logos', 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['logo' => __('validation.uploaded', ['attribute' => __('admin.logo_file')])]);
        }

        try {
            PortfolioProfile::firstOrCreate(['id' => PortfolioProfile::SINGLETON_ID]);
            $previous = $this->replaceLogo($path);
        } catch (Throwable $error) {
            $disk->delete($path);

            throw $error;
        }

        if ($previous !== null) {
            $disk->delete($previous);
        }

        return to_route('portfolio-admin.profile.edit')->with('status', __('admin.saved'));
    }

    public function destroy(): RedirectResponse
    {
        $previous = $this->replaceLogo(null);
        if ($previous !== null) {
            Storage::disk('local')->delete($previous);
        }

        return to_route('portfolio-admin.profile.edit')->with('status', __('admin.logo_deleted'));
    }

    private function replaceLogo(?string $path): ?string
    {
        return DB::transaction(function () use ($path): ?string {
            $profile = PortfolioProfile::query()->lockForUpdate()->find(PortfolioProfile::SINGLETON_ID);
            if ($profile === null) {
                return null;
            }

            $previous = $profile->logoPath();
            $details = $profile->details;
            if ($path === null) {
                unset($details['logo_path']);
            } else {
                $details['logo_path'] = $path;
            }
            $profile->update(['details' => $details]);

            return $previous;
        }, 3);
    }
}
