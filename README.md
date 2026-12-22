# ocd-mariadb

![No AI](https://custom-icon-badges.demolab.com/badge/No%20AI-2f2f2f?logo=non-ai&logoColor=white&logoSize=auto)
![PHP Version](https://img.shields.io/badge/PHP-%E2%89%A58.6-4f5b93)
![Packagist Version](https://img.shields.io/packagist/v/slendium/ocd-mariadb)
![Packagist License](https://img.shields.io/packagist/l/slendium/ocd-mariadb)
![Packagist Downloads](https://img.shields.io/packagist/dt/slendium/ocd-mariadb)

MariaDB backend for the [slendium/ocd](https://git.frisiapp.com/slendium/ocd) ORM.

## Installation

Run `composer require slendium/ocd-mariadb` to add it to your project.

## Testing

Testing the implementation requires setting up a test database.
Create a file called `phpunit-dbconfig.php` and declare the following constants: `MARIA_HOST`, `MARIA_DBNAME`,
`MARIA_USER` and `MARIA_PASS`.
All must be strings, but the username and password may also be `null`.
The test database must be empty before running the tests.
