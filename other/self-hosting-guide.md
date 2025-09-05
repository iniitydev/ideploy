# Self-Hosting Coolify: A Comprehensive Guide

This guide provides a step-by-step walkthrough for deploying and configuring a self-hosted Coolify instance on your own infrastructure.

## 1. Introduction

Coolify is a powerful open-source tool that allows you to manage your servers, applications, and databases with ease. This guide will help you set up your own Coolify instance, making you the master of your own PaaS.

## 2. Server Preparation

Before installing Coolify, you need to prepare your server.

### 2.1. Operating System

Coolify is designed to run on most Linux distributions. We recommend using the latest LTS (Long-Term Support) version of **Ubuntu** (e.g., Ubuntu 22.04).

### 2.2. System Requirements

*   **CPU**: 2 vCPUs or more
*   **RAM**: 2 GB or more
*   **Disk Space**: 30 GB or more

### 2.3. Dependencies

The Coolify installation script will automatically install most of the required dependencies, including Docker. However, it's a good practice to ensure your system is up-to-date before starting.

```bash
sudo apt-get update && sudo apt-get upgrade -y
```

## 3. Installing Coolify

1.  SSH into your server as the `root` user.
2.  Run the official Coolify installation script:

    ```bash
    curl -fsSL https://cdn.coollabs.io/coolify/install.sh | bash
    ```

3.  The script will install Coolify and all its dependencies. This process may take several minutes.
4.  Once the installation is complete, you can access the Coolify UI at `http://<your_server_ip>:8000`.

## 4. DNS Configuration

To make your Coolify instance accessible via your domain (`www.ideploy.space`), you need to configure your DNS records.

1.  Log in to your domain registrar's control panel.
2.  Create an **A record** that points your domain to your server's public IP address.

    *   **Type**: `A`
    *   **Host**: `www` (or `@` if you want to use the root domain)
    *   **Value**: `<your_server_ip>`
    *   **TTL**: 3600 (or your preferred value)

It may take some time for the DNS changes to propagate.

## 5. Reverse Proxy and SSL

To secure your Coolify instance with SSL and make it accessible on the standard HTTPS port (443), you need to set up a reverse proxy. We will provide configurations for both **Caddy** and **Nginx**.

### 5.1. Caddy (Recommended for Beginners)

Caddy is a modern web server that automatically handles SSL certificate issuance and renewal.

1.  **Install Caddy**: Follow the official Caddy installation instructions for your distribution: [https://caddyserver.com/docs/install](https://caddyserver.com/docs/install)

2.  **Create a Caddyfile**: Create a file named `Caddyfile` in `/etc/caddy/` with the following content:

    ```
    www.ideploy.space {
        reverse_proxy localhost:8000
    }
    ```

3.  **Start Caddy**:

    ```bash
    sudo systemctl start caddy
    ```

Caddy will automatically obtain an SSL certificate for `www.ideploy.space` from Let's Encrypt and start proxying requests to your Coolify instance.

### 5.2. Nginx

Nginx is a powerful and popular web server.

1.  **Install Nginx**:

    ```bash
    sudo apt-get install -y nginx
    ```

2.  **Install Certbot** (for SSL certificates):

    ```bash
    sudo apt-get install -y certbot python3-certbot-nginx
    ```

3.  **Create an Nginx configuration file**: Create a file named `coolify.conf` in `/etc/nginx/sites-available/` with the following content:

    ```nginx
    server {
        listen 80;
        server_name www.ideploy.space;

        location / {
            proxy_pass http://localhost:8000;
            proxy_set_header Host $host;
            proxy_set_header X-Real-IP $remote_addr;
            proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
            proxy_set_header X-Forwarded-Proto $scheme;
        }
    }
    ```

4.  **Enable the site and restart Nginx**:

    ```bash
    sudo ln -s /etc/nginx/sites-available/coolify.conf /etc/nginx/sites-enabled/
    sudo systemctl restart nginx
    ```

5.  **Obtain an SSL certificate**:

    ```bash
    sudo certbot --nginx -d www.ideploy.space
    ```

    Certbot will automatically obtain an SSL certificate and configure Nginx to use it.

## 6. Deploying Essential Apps

Coolify comes with a catalog of pre-built applications that you can deploy with a single click. Here's how to deploy **GitLab** and **Sonatype Nexus**.

1.  Log in to your Coolify instance.
2.  Navigate to the **Applications** section.
3.  Click on **Create Application**.
4.  Select **From Catalog**.
5.  **To deploy GitLab**:
    *   Search for "GitLab".
    *   Select the GitLab template.
    *   Follow the on-screen instructions to configure and deploy your GitLab instance.
6.  **To deploy Sonatype Nexus**:
    *   Search for "Nexus".
    *   Select the Sonatype Nexus template.
    *   Follow the on-screen instructions to configure and deploy your Nexus instance.

## 7. Automated Deployment from GitHub

To automatically update your Coolify instance when you push changes to your GitHub repository, you can set up a GitHub Action that triggers a webhook.

To automatically update your Coolify instance when you push changes to your GitHub repository, you can set up a webhook in your GitHub repository that triggers a deployment in Coolify.

### 7.1. Get the Deploy Webhook URL

1.  In your Coolify instance, navigate to the application you want to set up automated deployments for.
2.  Go to the **Webhooks** tab in the application's configuration.
3.  You will find the **Deploy Webhook** URL here. Copy this URL.

### 7.2. Create a Webhook in GitHub

1.  Go to your GitHub repository and click on **Settings**.
2.  In the left sidebar, click on **Webhooks**.
3.  Click on the **Add webhook** button.
4.  **Payload URL**: Paste the Deploy Webhook URL you copied from Coolify.
5.  **Content type**: Select `application/json`.
6.  **Secret**: It is highly recommended to set a webhook secret. This secret will be used to verify that the webhook is coming from GitHub. You will need to add this same secret to your application's configuration in Coolify.
7.  **Which events would you like to trigger this webhook?**: Select "Just the `push` event."
8.  Click **Add webhook**.

### 7.3. Using GitHub Actions (Optional)

Instead of a simple webhook, you can use a GitHub Action for more control over your deployment process. Here is an example of a GitHub Action workflow that triggers a deployment on every push to the `main` branch:

```yaml
# .github/workflows/coolify-deploy.yml

name: Deploy to Coolify

on:
  push:
    branches:
      - main

jobs:
  deploy:
    runs-on: ubuntu-latest
    steps:
      - name: Checkout code
        uses: actions/checkout@v3

      - name: Trigger Coolify Deployment
        uses: appleboy/curl-action@master
        with:
          url: <YOUR_COOLIFY_DEPLOY_WEBHOOK_URL>
          method: POST
          headers: |
            {
              "Content-Type": "application/json",
              "X-GitHub-Event": "push"
            }
          body: ${{ toJSON(github.event) }}
          secrets: |
            {
              "COOLIFY_WEBHOOK_SECRET": "${{ secrets.COOLIFY_WEBHOOK_SECRET }}"
            }
```

**Note:** You will need to replace `<YOUR_COOLIFY_DEPLOY_WEBHOOK_URL>` with your actual deploy webhook URL and create a repository secret named `COOLIFY_WEBHOOK_SECRET` with the value of your webhook secret.

## 8. Conclusion

You have successfully deployed and configured a self-hosted Coolify instance. You are now ready to explore its features and build your own service ecosystem.
