# DOCKER

- Make sure you have [Docker and Docker-compose](https://docs.docker.com/compose/install/) installed.
- run `docker-compose up`
  - The portal will be deployed on `http://localhost:8000/`.
    You can log in as one of the mock users: ga11bab (student), go42tum (employee), go44tum (management member), go45tum (admin), or go46tum (superadmin). Password same for all: `123`
    Some of them have different privileges (for example, only go44tum and go46tum can manage thesis grades); this is defined in `.docker/db/init/02-users.sql`.
  - Emails will be sent to a mock SMTP server and can be viewed at `http://localhost:8025`.
  - The database can be viewed on PHPMyAdmin at `http://localhost:8036`; the username and password are `root` and `admin` (or alternatively, `myuser` and `mypassword`).
- src/index_includes.dist.php needs to be duplicated into index_includes.php (this file is individual for each system, so it's not part of the repositories)
- For changes to the database: please delete the whole container and rebuild from scratch.

## File permissions

- Windows and MacOS users: ignore any warnings from docker-compose about undefined $UID or $GID variables.
- Linux users: If you need the Docker container to write any files to your filesystem, you will need to provide it with your user and group id so that it writes those files with the correct permissions.
  For this, you should use one of these commands:

`UID=$UID GID=$GID docker-compose up --build`

or

```bash
export UID=$UID && export GID=$GID
docker-compose up --build
```

# INIT FOR SERVER DEPLOYMENT

## REQUIREMENTS
-	Shared Mailbox portal@*.tum.de (or similar) with send-permission for our system account

## DOCUMENTATION
* our TUMonline webservice token needs the following permissions:
  * exportCoursesByPerson
  * exportNextYearsCoursesByOrganization
  * exportOrganization
  * exportPersonRolesByOrganization
  * exportPersonsByOrganization
  * exportCourse
  * exportCoursesByOrganization
  * exportPerson
* our LDAP-User needs the following read permissions:
  * imorgzug
  * imaffiliationprim
  * imaffiliation
  * imhauptemail
  * imedupersonfeaturesofstudy
  * imemailadressen
  * imvorname
  * imanzeigename
  * sn
  * imtitelanrede
  * immatrikelnr
  * uid

## GITLAB PREPARATION

- CREATE KEY ssh-keygen -t rsa -b 2048 -C "XXX PORTAL"
- ADD SSH KEY at https://gitlab.lrz.de/-/profile/keys

## CONFIGURATION

To deploy the Koinon portal on a new server, put all configuration information in a file called `.env` at the top-level directory (just outside the src/ folder).
You can copy the template file .env.example and fill in the missing values.
Create the following directories one level above public:

- uploads
- logs
- bin
- thesis

## INSTALL COMPOSER

```bash
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"

php composer-setup.php

php -r "unlink('composer-setup.php');"

php ../bin/composer.phar install
```

## SETUP CRONJOB

```bash
cd webserver/htdocs/cron

nano cron.template.sh -> adjust URL and save to cron.sh

chmod +x cron.sh

crontab -e

10 05 * * * /nfs/web_tum/www/X/di67XXX/webserver/htdocs/cron/cron.sh >> /nfs/web_tum/www/X/di67XXX/webserver/cronjobs/crons.log 2>&1
```

## LINTING 

Before you push the code please run the following commands 

### Run the linter: phpstan and php-cs-fixer 

```bash
composer run-script lint
```
or with Docker: 

```bash
composer run-script docker:lint
```

### Fix formatting automatically: 

```bash
composer run-script lint:fix
```

or with Docker:

```bash
composer run-script docker:lint:fix
```

## Database Migrations 

Database migrations allow you to version control your database schema alongside your application code, ensuring all environments (development, staging, production) have the same schema.

Migrations provide several benefits. They ensure consistency by applying the same schema changes across all environments. Automation of these changes reduces human error during deployment. Migrations also offer traceability, allowing you to track the history of changes, which aids in audits and understanding the evolution of your database schema.

**Warning**: Never, NEVER, make manual changes to the production database. Use migrations only. Manual changes can lead to discrepancies between environments, complicate rollbacks, and disrupt automated deployment processes.

We use PHINX for migrations: here is the documentation https://book.cakephp.org/phinx/0/en/contents.html

### Creating Migrations 

```bash
vendor/bin/phinx create MigrationName
```

Documentation: https://book.cakephp.org/phinx/0/en/migrations.html

#### Run Migrations

```bash
vendor/bin/phinx migrate
```

### Seeds 

See the documentation: https://book.cakephp.org/phinx/0/en/seeding.html

Create Seed: 
```bash
vendor/bin/phinx seed:create SeedName
```

Run Seeds: 
```bash
vendor/bin/phinx seed:run
```

### Changing the Access Server PHP Version

First if it doesn't exist already we need to create a folder in the root directory of the Server.
Log-in with puTTy with the specific username and password of the access host. Then create the directory:

```bash
mkdir --parents --mode=02700 --verbose $HOME/bin/Overlay #Overlay is just a name that makes sense. $HOME is the root of the access host, it can also be called with '~'

cd $HOME/bin/Overlay

ln --symbolic --verbose /usr/bin/php8.x php #can create symbolic links with other php versions aswell, after checking whats available.
```
Now we need to add our new folder in the default $PATH of our access server.

```bash
nano ~/.bash_profile #or nano ~/.bash_login or nano ~/.profile. This is the ranking of the Bash profiles in order of who gets read and executed first.

#if it doesnt exist, create it 
touch ~/.bash_profile

expr match "$PATH" ".*$HOME/bin/Overlay:" > /dev/null || export PATH="$HOME/bin/Overlay:$PATH"  #The first line checks if "Overlay" is already in $PATH. If it's not there, the second line adds it at the beginning.

source ~/.bash_profile  #applies the changes.

composer diagnose  #to see what php version the composer is using(this means that all the webhooks and scripts will run on this version)

ln -sfnv /usr/bin/php8.x php #run this command inside the Overlay folder to reset the previous php version and set it to the new desired one
```

### PhpUnitTests
1) Phpunit extension must be installed locally.
2) Setup your `.env` variables, `SQL_HOST` must be an ip and not a domain!
3) Tests can be triggered via IDE terminal:
```bash
#'tests' is the argument, representing path to desired tests
php vendor/bin/phpunit tests
```
