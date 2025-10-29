# Testing Documentation

This document provides comprehensive information about the testing setup and how to run tests for the News Aggregator project.

## Test Structure

The project includes both **Unit Tests** and **Integration Tests** organized as follows:

```
tests/
├── Feature/                    # Integration Tests
│   ├── AuthenticationTest.php
│   ├── NewsApiTest.php
│   ├── NewsAggregationIntegrationTest.php
│   ├── FetchNewsCommandTest.php
│   └── ExampleTest.php
├── Unit/                       # Unit Tests
│   ├── NewsModelTest.php
│   ├── NewsAggregationServiceTest.php
│   ├── NewsSourceServicesTest.php
├── Helpers/                    # Test Helpers
│   └── TestHelpers.php
└── CreatesApplication.php
```

## Test Categories

### Unit Tests
- **NewsModelTest**: Tests the News model functionality, fillable fields, casts, and relationships
- **NewsAggregationServiceTest**: Tests the news aggregation service logic and error handling
- **NewsSourceServicesTest**: Tests individual news source services (NewsAPI, Guardian, NYTimes)

### Integration Tests
- **AuthenticationTest**: Tests user registration, login, logout, and profile endpoints
- **NewsApiTest**: Tests all news API endpoints including filtering, pagination, and search
- **NewsAggregationIntegrationTest**: Tests the complete news aggregation workflow
- **FetchNewsCommandTest**: Tests the artisan command for fetching news

## Test Helpers and Factories

### TestHelpers Trait
The `TestHelpers` trait provides common functionality for tests:
- `createAuthenticatedUser()`: Creates and authenticates a user for testing
- `createNewsArticles()`: Creates news articles for testing
- `mockNewsApiResponse()`: Mocks NewsAPI responses
- `mockGuardianApiResponse()`: Mocks Guardian API responses
- `mockNYTimesApiResponse()`: Mocks NYTimes API responses
- `assertJsonResponseStructure()`: Asserts JSON response structure
- `assertPaginationStructure()`: Asserts pagination structure

### Factories
- **NewsFactory**: Creates test news articles with various configurations
- **UserFactory**: Creates test users (Laravel default)

## Running Tests

### Run All Tests
```bash
php artisan test
```

### Run Specific Test Suites
```bash
# Run only unit tests
php artisan test --testsuite=Unit

# Run only feature tests
php artisan test --testsuite=Feature
```

### Run Specific Test Classes
```bash
# Run authentication tests
php artisan test tests/Feature/AuthenticationTest.php

# Run news model tests
php artisan test tests/Unit/NewsModelTest.php
```

### Run Specific Test Methods
```bash
# Run a specific test method
php artisan test --filter=test_user_can_register_with_valid_data
```

### Run Tests with Coverage
```bash
# Generate test coverage report
php artisan test --coverage

# Generate HTML coverage report
php artisan test --coverage-html coverage/
```

## Test Configuration

### PHPUnit Configuration
The `phpunit.xml` file is configured for testing with:
- SQLite in-memory database
- Array cache driver
- Disabled external services (Telescope, Pulse)
- Testing environment variables

### Test Environment
Tests run in a separate environment with:
- In-memory SQLite database
- Mocked external API calls
- Disabled logging and notifications
- Array-based cache and session drivers

## Best Practices

1. **Use RefreshDatabase**: Always use `RefreshDatabase` trait for tests that interact with the database
2. **Mock External APIs**: Always mock external API calls to avoid network dependencies
3. **Test Edge Cases**: Include tests for error conditions, empty data, and edge cases
4. **Use Descriptive Names**: Test method names should clearly describe what is being tested
5. **One Assertion Per Test**: Each test should focus on testing one specific behavior
6. **Use Factories**: Use factories for creating test data instead of hardcoded values
7. **Test Both Success and Failure**: Test both successful operations and error conditions


## Test Coverage Goals

The test suite aims for:
- **Unit Tests**: 90%+ coverage of business logic
- **Integration Tests**: 100% coverage of API endpoints
- **Feature Tests**: Complete workflow testing
- **Error Handling**: Comprehensive error condition testing

This testing setup ensures the reliability and maintainability of the News Aggregator application.
