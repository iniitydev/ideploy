<div>
    <h1>Import from a Git Repository</h1>
    <div class="pb-4">You can deploy any public or private Git repository.</div>
    <form class="flex flex-col gap-2" wire:submit='submit'>
        <div class="flex gap-2">
            <x-forms.input id="repository_url" required label="Repository URL"
                helper="<a class='text-white' href='https://coolify.io/docs/server/openssh' target='_blank'>SSH key</a> is required for private repositories." />
            <x-forms.button wire:click.prevent="updatedRepositoryUrl">Check repository</x-forms.button>
        </div>
        <div class="flex gap-2">
            <x-forms.input id="port" required label="Port"
                helper="Which port your application is using? Useful for healthchecks." />
            <x-forms.select wire:model.live="build_pack" label="Build Pack" required>
                <option value="nixpacks">Nixpacks</option>
                <option value="static">Static</option>
                <option value="dockerfile">Dockerfile</option>
                <option value="dockercompose">Docker Compose</option>
            </x-forms.select>
            @if ($build_pack === 'static')
                <x-forms.input id="publish_directory" label="Publish Directory" />
            @endif
        </div>
        <x-forms.button type="submit">
            Continue
        </x-forms.button>
    </form>
</div>
