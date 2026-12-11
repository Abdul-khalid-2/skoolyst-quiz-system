@extends('layouts.app')

<?php $metaDescription = 'Contact Skoolyst MCQs: email and phone details for questions, feedback and corrections about our MCQs for MDCAT, ECAT, CSS, PPSC and school exams.'; ?>
@section('title', 'Contact Us')
@section('meta_description', $metaDescription)

@section('schema')
<script type="application/ld+json"><?= schema_json(page_type_schema('ContactPage', 'Contact Skoolyst MCQs', canonical_url())) ?></script>
@endsection

@section('content')
@include('components.breadcrumb', ['breadcrumbs' => [['label' => 'Contact', 'url' => '#']]])

<section class="sk-page-header">
    <div class="container">
        <h1>Contact Skoolyst MCQs</h1>
        <p>Questions, feedback or a correction for a question? Get in touch.</p>
    </div>
</section>

<section class="sk-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 sk-prose">
                <h2>Email</h2>
                <p><a href="mailto:{{ config('seo.contact_email') }}">{{ config('seo.contact_email') }}</a></p>

                <h2>Phone</h2>
                <p><a href="tel:{{ config('seo.contact_phone') }}">{{ config('seo.contact_phone_display') }}</a></p>

                <h2>Found a mistake in an MCQ?</h2>
                <p>Please email us the page link and the question, and tell us what is wrong. We will review it.</p>

                <p class="text-secondary-custom mt-4">See also <a href="{{ route('about') }}">About</a>, <a href="{{ route('privacy-policy') }}">Privacy Policy</a> and <a href="{{ route('terms') }}">Terms of Service</a>.</p>
            </div>
        </div>
    </div>
</section>
@endsection
