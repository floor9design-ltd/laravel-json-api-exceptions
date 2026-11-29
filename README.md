# Laravel JSON:API Exceptions

Easily render Laravel API exceptions as consistent [JSON:API error responses](https://jsonapi.org/format/#errors).

[![Latest Version](https://img.shields.io/github/v/release/floor9design-ltd/laravel-json-api-exceptions?include_prereleases&style=plastic)](https://github.com/floor9design-ltd/laravel-json-api-exceptions/releases)
[![Packagist](https://img.shields.io/packagist/v/floor9design/laravel-json-api-exceptions?style=plastic)](https://packagist.org/packages/floor9design/laravel-json-api-exceptions)
[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=plastic)](LICENCE.md)

[![Build Status](https://img.shields.io/codecov/c/github/floor9design-ltd/laravel-json-api-exceptions?style=plastic)](https://codecov.io/gh/floor9design-ltd/laravel-json-api-exceptions)

[![Github Downloads](https://img.shields.io/github/downloads/floor9design-ltd/laravel-json-api-exceptions/total?style=plastic)](https://github.com/floor9design-ltd/laravel-json-api-exceptions)
[![Packagist Downloads](https://img.shields.io/packagist/dt/floor9design/laravel-json-api-exceptions?style=plastic)](https://packagist.org/packages/floor9design/laravel-json-api-exceptions)


## Introduction

The JSON API has a precise response format. This set of classes allows these to be easily created and interrogated,
meaning easy and reliable output/input processing.

The `floor9design-ltd/json-api-formatter` package offers a great way to automatically format these, easing the process
significantly.

However, in real life development generic or system errors can be an afterthought and sometimes left out. This package 
offers a well-rounded boilerplate for the Laravel framework, so that these are taken care of in a few minutes.

It gives a shared exception renderer. 

## Features

- Simple setup in Laravel
- Easy use; simply throw an exception inside your Laravel logic and this will be caught and displayed professionally
- Consistent JSON:API responses. 
- Standard responses for authentication, authorisation, validation and resource lookup failures.
- Wide range of errors recognised

## Requirements

The renderer uses [JSON:API Formatter](https://github.com/floor9design-ltd/json-api-formatter) to build error documents. 

## Documentation

- [Installation](docs/project/installation.md) covers setup.
- [Extending](docs/project/extending.md) covers how to modify or add your own exceptions.

## Project status

This README describes the planned first release. The package and linked guides are in development.

## Credits

- [Floor9design](https://floor9design.com)
- [Rick Morice](https://github.com/elb98rm)

As always - a github watch/star and a follow is appreciated!