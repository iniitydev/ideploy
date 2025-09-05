# Git Importer Design Document

This document outlines the design for a new "Git Importer" feature in Coolify. This feature will allow users to easily import a Git repository from any provider (GitHub, GitLab, Bitbucket, etc.) and deploy it as an application.

## 1. Goals

*   Provide a unified and streamlined user experience for importing Git repositories.
*   Support multiple Git providers, starting with GitHub, GitLab, and Bitbucket.
*   Handle both public and private repositories.
*   Support different authentication methods (OAuth, deploy keys).
*   Make it easy to extend the importer to support new Git providers in the future.

## 2. User Experience

The user flow for importing a Git repository will be as follows:

1.  The user navigates to the "Create New Resource" page.
2.  They select the "Import from Git Repository" option.
3.  They are presented with a new screen where they can enter the URL of their Git repository.
4.  As the user types the URL, Coolify will automatically detect the Git provider.
5.  If the repository is public, Coolify will attempt to detect the default branch.
6.  If the repository is private, Coolify will prompt the user to authenticate. The authentication method will depend on the provider and the user's configuration (e.g., if they have a GitHub App configured, they will be prompted to use it).
7.  Once the repository is accessed, the user can select a branch and configure the application settings (port, build pack, etc.).
8.  The user clicks "Deploy", and Coolify creates the new application.

## 3. Technical Design

### 3.1. Frontend (Livewire Component)

A new Livewire component, `app/Livewire/Project/New/GitImporter.php`, will be created. This component will be responsible for the entire UI of the importer.

*   **Properties**:
    *   `repository_url`: The URL of the Git repository.
    *   `git_provider`: The detected Git provider (e.g., 'github', 'gitlab', 'bitbucket').
    *   `branches`: A list of available branches for the repository.
    *   `selected_branch`: The branch selected by the user.
    *   `is_private`: A boolean indicating whether the repository is private.
    *   `auth_method`: The authentication method to be used ('oauth', 'deploy_key', 'none').
    *   Other application configuration properties (port, build_pack, etc.).

*   **Methods**:
    *   `updatedRepositoryUrl()`: This method will be called whenever the `repository_url` property changes. It will parse the URL, detect the provider, and check if the repository is public or private.
    *   `loadBranches()`: This method will fetch the list of branches for the repository using the appropriate API.
    *   `authenticate()`: This method will handle the authentication flow for private repositories.
    *   `submit()`: This method will create the new `Application` record in the database.

### 3.2. Backend

The backend logic will be encapsulated in a new service class, `app/Services/GitImporterService.php`. This service will be responsible for interacting with the different Git provider APIs.

*   **Git Provider Adapters**: The service will use the Adapter pattern to support multiple Git providers. For each provider, there will be a corresponding adapter class (e.g., `app/Services/Git/GithubAdapter.php`, `app/Services/Git/GitlabAdapter.php`). Each adapter will implement a common interface, `app/Services/Git/GitProviderInterface.php`.

*   **`GitProviderInterface`**: This interface will define the methods that each adapter must implement:
    *   `getBranches(string $repository): array`
    *   `getRepository(string $repository): array`
    *   `checkIfRepositoryIsPublic(string $repository): bool`

*   **`GitImporterService`**: This service will have a `detectProvider()` method that takes a repository URL and returns the appropriate adapter. It will then use the adapter to fetch the necessary information about the repository.

### 3.3. Database

No major database schema changes are anticipated for this feature. The existing `applications` table should be sufficient to store the necessary information about the imported applications. We may need to add a new column to the `source_credentials` table to store the Git provider name.

## 4. Implementation Plan

**Current Status (as of 2025-09-05):** Phase 1 is partially complete. The `GitImporter` Livewire component has been created and integrated into the UI. The basic logic for detecting the Git provider based on the URL has been implemented. The core backend services (`GitImporterService`, `GitProviderInterface`, and adapters) have not yet been created.

1.  **Phase 1: Core Functionality**
    *   Create the `GitImporter` Livewire component.
    *   Create the `GitImporterService` and the `GitProviderInterface`.
    *   Implement the `GithubAdapter` for public repositories.
    *   Integrate the new importer into the "Create New Resource" page.

2.  **Phase 2: Private Repositories and GitLab Support**
    *   Implement authentication for private GitHub repositories using OAuth and deploy keys.
    *   Implement the `GitlabAdapter` for public and private GitLab repositories.

3.  **Phase 3: Bitbucket Support and Refinements**
    *   Implement the `BitbucketAdapter`.
    *   Refine the UI and add any missing features.

## 5. Future Enhancements

*   **Automatic Language/Framework Detection**: Automatically detect the language or framework of the repository and suggest a suitable build pack.
*   **Support for more Git providers**: Add support for other Git providers like Gitea, etc.
*   **Import from a ZIP file**: Allow users to upload a ZIP file containing a Git repository.
