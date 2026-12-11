@php
    use App\Actions\RegisterMember;

    $passingYears = collect(RegisterMember::passingYears())->mapWithKeys(fn (int $year): array => [$year => $year])->all();
@endphp

{{-- The new-member fields shared by the membership form and the event registration form; handled by RegisterMember. --}}
<fieldset class="flex flex-col gap-4.5">
    <legend class="pb-4.5 text-[22px] font-bold">Personal Information</legend>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-form.input name="name" label="Full Name *" autocomplete="name" required />
        <x-form.input name="email" label="Email Address" type="email" autocomplete="email" />
        <div class="sm:col-span-2">
            <x-form.input name="phone" label="Mobile Number *" hint="(Please Provide Your WhatsApp Number, If Available)" type="tel" autocomplete="tel" placeholder="01XXXXXXXXX" required />
        </div>
        <div class="sm:col-span-2">
            <x-form.textarea name="address" label="Current / Permanent Address" rows="3" />
        </div>
        <x-form.input name="photo" label="Profile Photo" hint="(Maximum file size: 2 MB. Supported formats: JPG, JPEG, PNG and WEBP.)" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" />
    </div>
</fieldset>

<fieldset class="flex flex-col gap-4.5">
    <legend class="pb-4.5 text-[22px] font-bold">Academic &amp; Professional Details</legend>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-form.select name="degree" label="Degree Earned *" placeholder="Select Your Degree" :options="RegisterMember::degreeOptions()" required />
        <x-form.select name="passing_year" label="Passing Year *" hint="(As Mentioned on Your Certificate)" placeholder="Select Passing Year" :options="$passingYears" required />
        <x-form.input name="position" label="Current Profession / Designation (Optional)" autocomplete="organization-title" />
        <x-form.input name="organization" label="Current Organization / Workplace" autocomplete="organization" />
    </div>
</fieldset>
