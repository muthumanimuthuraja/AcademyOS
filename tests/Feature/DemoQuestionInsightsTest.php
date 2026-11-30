<?php

namespace Tests\Feature;

use Tests\TestCase;

class DemoQuestionInsightsTest extends TestCase
{
    public function test_neet_demo_shows_question_accuracy_and_revision_priority(): void
    {
        $this->get('/demo?section=analytics&program=neet&answer=B')
            ->assertOk()
            ->assertSee('Question difficulty and accuracy')
            ->assertSee('67% accuracy')
            ->assertSee('Moderate')
            ->assertSee('Priority revision question');
    }

    public function test_jee_demo_shows_numeric_answer_insights(): void
    {
        $this->get('/demo?section=analytics&program=jee&answer=A')
            ->assertOk()
            ->assertSee('Mathematics')
            ->assertSee('33% accuracy')
            ->assertSee('Hard');
    }
}
