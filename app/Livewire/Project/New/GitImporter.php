<?php

namespace App\Livewire\Project\New;

use App\Models\Application;
use App\Models\Project;
use App\Models\StandaloneDocker;
use App\Models\SwarmDocker;
use Livewire\Component;
use Spatie\Url\Url;

class GitImporter extends Component
{
    public string $repository_url;
    public int $port = 3000;
    public string $type;
    public $parameters;
    public $query;
    public string $build_pack = 'nixpacks';
    public ?string $publish_directory = null;
    public ?string $git_provider = null;
    public bool $is_static = false;

    protected $rules = [
        'repository_url' => 'required|url',
        'port' => 'required|numeric',
        'build_pack' => 'required|string',
        'publish_directory' => 'nullable|string',
    ];

    protected $validationAttributes = [
        'repository_url' => 'repository',
        'port' => 'port',
        'build_pack' => 'build pack',
        'publish_directory' => 'publish directory',
    ];

    public function mount()
    {
        $this->parameters = get_route_parameters();
        $this->query = request()->query();
    }

    public function updatedBuildPack()
    {
        if ($this->build_pack === 'static') {
            $this->is_static = true;
        } else {
            $this->is_static = false;
        }
    }
    public function render()
    {
        return view('livewire.project.new.git-importer');
    }
    public function updatedRepositoryUrl()
    {
        $this->validate(['repository_url' => 'url']);
        try {
            $url = Url::fromString($this->repository_url);
            $host = $url->getHost();
            if (str_contains($host, 'github.com')) {
                $this->git_provider = 'github';
            } elseif (str_contains($host, 'gitlab.com')) {
                $this->git_provider = 'gitlab';
            } elseif (str_contains($host, 'bitbucket.org')) {
                $this->git_provider = 'bitbucket';
            } else {
                $this->git_provider = 'other';
            }
        } catch (\Throwable $e) {
            return handleError($e, $this);
        }
    }

    public function submit()
    {
        try {
            $this->validate();
            $destination_uuid = $this->query['destination'];
            $project_uuid = $this->parameters['project_uuid'];
            $environment_uuid = $this->parameters['environment_uuid'];

            $destination = StandaloneDocker::where('uuid', $destination_uuid)->first();
            if (! $destination) {
                $destination = SwarmDocker::where('uuid', $destination_uuid)->first();
            }
            if (! $destination) {
                throw new \Exception('Destination not found. What?!');
            }
            $destination_class = $destination->getMorphClass();

            $project = Project::where('uuid', $project_uuid)->first();
            $environment = $project->load(['environments'])->environments->where('uuid', $environment_uuid)->first();

            $application_init = [
                'name' => generate_random_name(),
                'git_repository' => $this->repository_url,
                'git_branch' => 'main',
                'ports_exposes' => $this->port,
                'publish_directory' => $this->publish_directory,
                'environment_id' => $environment->id,
                'destination_id' => $destination->id,
                'destination_type' => $destination_class,
                'build_pack' => $this->build_pack,
            ];

            if ($this->build_pack === 'dockerfile' || $this->build_pack === 'dockerimage') {
                $application_init['health_check_enabled'] = false;
            }

            $application = Application::create($application_init);

            $fqdn = generateFqdn($destination->server, $application->uuid);
            $application->fqdn = $fqdn;
            $application->save();

            return redirect()->route('project.application.configuration', [
                'application_uuid' => $application->uuid,
                'environment_uuid' => $environment->uuid,
                'project_uuid' => $project->uuid,
            ]);
        } catch (\Throwable $e) {
            return handleError($e, $this);
        }
    }
}
