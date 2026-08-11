@extends('errors.layout')

@section('code', '403')

@section('title', 'Access denied')

@section('message', 'You do not have permission to view this page.')

@section('hint', 'If you believe this is a mistake, please contact the school administration.')

@section('primary-url', '/dashboard')

@section('primary-label', 'Back to dashboard')
