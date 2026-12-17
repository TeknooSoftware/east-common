Feature: Test EastDataMapper with mutable, visitable and immutable objects

  Scenario: Create a mutable object using EastDataMapper
    Given I have DI With Symfony initialized
    And a twig templating engine
    When Symfony will receive the POST request "https://foo.com/my_mutable_mapped/new" with "my_mutable_mapped_object%5Bname%5D=foo&my_mutable_mapped_object%5Bslug%5D=bar"
    Then The client must accept a response
    And An object must be persisted
    And It is redirect to "/my_mutable_mapped/edit/[a-zA-Z0-9]+"
    When the client follows the redirection
    And I should get in the form '{"name":"foo","slug":"bar","saved":"foo"}'

  Scenario: Update a mutable object using EastDataMapper
    Given I have DI With Symfony initialized
    And a twig templating engine
    And a object with id "foo" and '{"name":"foo","slug":"bar","saved":"bar"}'
    When Symfony will receive the POST request "https://foo.com/my_mutable_mapped/edit/foo" with "my_mutable_mapped_object%5Bname%5D=foo2&my_mutable_mapped_object%5Bslug%5D=bar3"
    Then The client must accept a response
    And An object "foo" must be updated
    And I should get in the form '{"name":"foo2","slug":"bar3","saved":"foo"}'

  Scenario: Create a visitable object using EastDataMapper
    Given I have DI With Symfony initialized
    And a twig templating engine
    When Symfony will receive the POST request "https://foo.com/my_visitable/new" with "my_visitable_object%5Bname%5D=foo&my_visitable_object%5Bslug%5D=bar"
    Then The client must accept a response
    And An object must be persisted
    And It is redirect to "/my_visitable/edit/[a-zA-Z0-9]+"
    When the client follows the redirection
    And I should get in the form '{"name":"foo","slug":"bar","saved":"foo"}'

  Scenario: Update a visitable object using EastDataMapper
    Given I have DI With Symfony initialized
    And a twig templating engine
    And a visitable object with id "foo" and '{"name":"foo","slug":"bar","saved":"bar"}'
    When Symfony will receive the POST request "https://foo.com/my_visitable/edit/foo" with "my_visitable_object%5Bname%5D=foo2&my_visitable_object%5Bslug%5D=bar3"
    Then The client must accept a response
    And An object "foo" must be updated
    And I should get in the form '{"name":"foo2","slug":"bar3","saved":"foo"}'

  Scenario: Update from the API one field of an immutable object, the other fields keep their values
    Given I have DI With Symfony initialized for API
    And a contact "foo" named "Foo" living at "1 main street" in "Caen" with the country "FR"
    When the API client sends a "PUT" JSON request to "https://foo.com/json/my_contact/foo" with:
      """
      {
        "address": {
          "city": "Paris"
        }
      }
      """
    Then the API response status code is 200
    And An object "foo" must be updated
    And the API response contains:
      """
      {
        "data": {
          "id": "foo",
          "name": "Foo",
          "address": {
            "street": "1 main street",
            "city": "Paris",
            "country": {
              "code": "FR"
            }
          }
        }
      }
      """

  Scenario: Empty from the API a field of an immutable object
    Given I have DI With Symfony initialized for API
    And a contact "foo" named "Foo" living at "1 main street" in "Caen" with the country "FR"
    When the API client sends a "PUT" JSON request to "https://foo.com/json/my_contact/foo" with:
      """
      {
        "address": {
          "street": ""
        }
      }
      """
    Then the API response status code is 200
    And An object "foo" must be updated
    And the API response contains:
      """
      {
        "data": {
          "id": "foo",
          "name": "Foo",
          "address": {
            "street": "",
            "city": "Caen",
            "country": {
              "code": "FR"
            }
          }
        }
      }
      """

  Scenario: Send to the API a value with a wrong format, for a field that an immutable object needs
    Given I have DI With Symfony initialized for API
    And a contact "foo" named "Foo" living at "1 main street" in "Caen" with the country "FR"
    When the API client sends a "PUT" JSON request to "https://foo.com/json/my_contact/foo" with:
      """
      {
        "identity": {
          "dateOfBirth": "not a date"
        }
      }
      """
    Then the API response status code is 400
    And the API response is a JSON response
    And the API response contains errors on the fields ".identity.dateOfBirth"

  Scenario: Send to the API an immutable object without a value that it needs
    Given I have DI With Symfony initialized for API
    And a contact "foo" named "Foo" living at "1 main street" in "Caen" with the country "FR"
    When the API client sends a "PUT" JSON request to "https://foo.com/json/my_contact/foo" with:
      """
      {
        "identity": {
          "dateOfBirth": null
        }
      }
      """
    Then the API response status code is 400
    And the API response is a JSON response
    And the API response contains errors on the fields ".identity"

  Scenario: Send to the API a value which has not the type that an immutable object needs
    Given I have DI With Symfony initialized for API
    And a contact "foo" named "Foo" living at "1 main street" in "Caen" with the country "FR"
    When the API client sends a "PUT" JSON request to "https://foo.com/json/my_contact/foo" with:
      """
      {
        "identity": {
          "dateOfBirth": "2000-01-01",
          "numberOfChildren": "two"
        }
      }
      """
    Then the API response status code is 400
    And the API response is a JSON response
    And the API response contains errors on the fields ".identity"
