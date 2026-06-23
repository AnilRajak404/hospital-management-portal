<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400"></a></p>

# Installing Instructions Florist

Laravel --version 9

## System Requirements

```shell
php version 8.0 and above
```

To get started with development, you need to install few tools

1. git

    `git` version 2.13.1 or higher. Download [git](https://git-scm.com/downloads) if you don't have it already.

    To check your version of git, run:

    ```shell
     git --version
     git config --global user.name "John Doe"
     git config --global user.email johndoe@example.com
    ```

2. node

    `node` version 16.15.1 or higher. Download [node](https://nodejs.org/en/download/) if you don't have it already.

    To check your version of node, run:

    ```shell
     node --version
    ```

3. npm

    `npm` version 5.6.1 or higher. You will have it after you install node.

    To check your version of npm, run:

    ```shell
     npm --version
    ```

4. composer

    Open [https://getcomposer.org/download/](https://getcomposer.org/download/) to view it in your browser. You will have it after you install composer.

    To check your version of composert, run:

    ```shell
     composer --version
    ```

## Setup

To set up a development environment, please follow these steps:

1. Clone the repo

    ```shell
     git clone https://gitlab.com/cordelia/cordelia-hms-project.git
    ```

2. Checkout to development Branch

    ```shell
     git checkout development
    ```

3. get pull all things in development Branch

    ```shell
     git pull origin development
    ```

4. Install the dependencies

    ```shell
    composer install &&  npm install --force && npm run dev
    ```

5. Create a New Branch and work on

    ```shell
     git chekcout -b <branchname>

    ```

6. Run Migration

    ```shell
     php artisan migrate
     php artisan db:seed

    ```

7. After Completed work just push the code

    ```shell
     git push origin <your created branch name>

    ```

    If you get an error, please check the console for more information.

    If you don't get an error, you are ready to start development.

8. Run the app

    ```shell
    php artisan serve

    Username : admin@hms.com
    Password : 123456789
    ```

    Project will be running in the browser.

    Open [http://localhost:8000/administrator](http://localhost:8000/administrator) to view it in your browser.

## Pull Request

There are 2 main work flows when dealing with pull requests:

-   Pull Request from a [forked repository](https://help.github.com/articles/fork-a-repo)
-   Pull Request from a branch within a repository

Here we are going to focus on 2. Creating a Topical Branch:

1. First, we will need to create a branch from the latest commit on master. Make sure your repository is up to date first using

    ```bash
     git pull origin development
    ```

    _Note:_ `git pull` does a `git fetch` followed by a `git merge` to update the local repo with the remote repo. For a more detailed explanation, see [this stackoverflow post](http://stackoverflow.com/questions/292357/whats-the-difference-between-git-pull-and-git-fetch).

2. To create a branch, use `git checkout -b <new-branch-name> [<base-branch-name>]`,

#
