@local @local_inlinegrades
Feature: Grades on the course page
  In order to see how I am doing without leaving the course
  As a student
  I need my grade under each quiz and assignment, with its details a click away

  Background:
    Given the following config values are set as admin:
      | enabled | 1 | local_inlinegrades |
    And the following "courses" exist:
      | fullname | shortname | format |
      | Algo     | ALGO      | topics |
    And the following "users" exist:
      | username | firstname | lastname |
      | prof     | Pat       | Teacher  |
      | stu      | Sam       | Student  |
    And the following "course enrolments" exist:
      | user | course | role           |
      | prof | ALGO   | editingteacher |
      | stu  | ALGO   | student        |
    And the following "question categories" exist:
      | contextlevel | reference | name           |
      | Course       | ALGO      | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype     | name            | questiontext       |
      | Test questions   | truefalse | Lists are fast  | Lists are fast.    |
      | Test questions   | truefalse | Trees are tall  | Trees are tall.    |
    And the following "activities" exist:
      | activity | course | name         | section | grade | assignsubmission_onlinetext_enabled |
      | quiz     | ALGO   | Quiz 1       | 1       | 10    |                                     |
      | assign   | ALGO   | Lab 1        | 1       | 20    | 1                                   |
    And quiz "Quiz 1" contains the following questions:
      | question       | page |
      | Lists are fast | 1    |
      | Trees are tall | 1    |
    And user "stu" has attempted "Quiz 1" with responses:
      | slot | response |
      | 1    | True     |
      | 2    | True     |

  @javascript @accessibility
  Scenario: A student sees their quiz grade and opens the marks for each question in a popup
    Given I log in as "stu"
    When I am on "Algo" course homepage
    Then I should see "10.00 / 10.00" in the "Quiz 1" "activity"
    And I should not see "Not submitted"
    And "[data-region='local_inlinegrades-summary']" "css_element" should not exist in the "Lab 1" "activity"
    When I click on "Grade details for Quiz 1" "button"
    Then I should see "Trees are tall" in the "Quiz 1" "dialogue"
    And I should see "Review attempt" in the "Quiz 1" "dialogue"
    And the page should meet accessibility standards with "wcag131, wcag141, wcag412" extra tests
    And I click on "Close" "button" in the "Quiz 1" "dialogue"
    And "Quiz 1" "dialogue" should not exist

  @javascript
  Scenario: A teacher sees the class only where someone has started, and can switch grades off for the course
    Given the following "activities" exist:
      | activity | course | name   | section |
      | quiz     | ALGO   | Quiz 2 | 1       |
    And I log in as "prof"
    And I am on "Algo" course homepage
    Then I should see "Average 10.00 / 10.00" in the "Quiz 1" "activity"
    And I should see "1 of 1 students attempted"
    And "[data-region='local_inlinegrades-summary']" "css_element" should not exist in the "Quiz 2" "activity"
    And "[data-region='local_inlinegrades-summary']" "css_element" should not exist in the "Lab 1" "activity"
    When I navigate to "Grades on course page" in current page administration
    And I set the field "Show grades on the course page" to "0"
    And I press "Save changes"
    And I am on "Algo" course homepage
    Then I should not see "Average 10.00 / 10.00"

  Scenario: Students cannot reach the course settings
    Given I log in as "stu"
    When I am on the "Algo" "course" page
    Then "Grades on course page" "link" should not exist in current page administration
