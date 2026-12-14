<x-portal.shell title="Alumni directory" active="directory">
    <section id="alumni-network" aria-labelledby="dir-title" class="flex scroll-mt-6 flex-col gap-6">
        <div class="flex flex-col gap-2">
            <h1 id="dir-title" class="text-[clamp(30px,3.4vw,42px)] leading-[1.05] font-extrabold tracking-tight">Alumni directory</h1>
            <p class="text-base text-muted">Search verified members by name, passing year or membership type. You control what appears on your own profile.</p>
        </div>
        <livewire:alumni-network :search="request()->string('search')->trim()->toString()" show-phone />
    </section>
</x-portal.shell>
