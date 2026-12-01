Feature: Render a view only from the route and the steps of the recipe
  As a developer, I need that the client of a page cannot give the variables of its view, with the query or the body
  of the request, when the route does not define them.

  Background:
    Given I have DI With Symfony initialized for API

  Scenario: The view of a page without a variable given by the request
    When the API client sends a "GET" request to "https://foo.com/view/page"
    Then the API response status code is 200
    And I should get "<p>Default title</p>"

  Scenario: The query of the request cannot give the key and the value of the object of the view
    When the API client sends a "GET" request to "https://foo.com/view/page?objectViewKey=title&objectInstance=Injected"
    Then the API response status code is 200
    And I should get "<p>Default title</p>"

  Scenario: The query of the request cannot give the object of the view when the route gives its key
    When the API client sends a "GET" request to "https://foo.com/view/page-with-key?objectInstance=Injected"
    Then the API response status code is 200
    And I should get "<p>Default title</p>"

  Scenario: The query of the request cannot give the parameters of the view
    When the API client sends a "GET" request to "https://foo.com/view/page?viewParameters[title]=Injected"
    Then the API response status code is 200
    And I should get "<p>Default title</p>"
