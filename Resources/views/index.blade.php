@extends('layouts.app')

@section('title_full', __('Manage Teams'))

@section('content')
<div class="section-heading">
    {{ __('Manage Teams & Members') }}
</div>

<div class="row-container">
    <div class="row">
        <div class="col-md-10 col-md-offset-1">
            <div class="panel panel-default">
                <div class="panel-body">
                    <p class="text-muted">
                        {{ __('Create teams, add or remove agents from each team, and click Save Teams to apply changes.') }}
                    </p>

                    <form method="POST" action="{{ route('customteams.save') }}">
                        {{ csrf_field() }}

                        <div id="teams-container">
                            @php
                                $userMap = [];
                                foreach ($users as $u) {
                                    $userMap[$u->id] = $u->getFullName() . ' (ID: ' . $u->id . ')';
                                }
                                if (empty($teams)) {
                                    $teams = [['id' => 'team_' . uniqid(), 'name' => '', 'user_ids' => []]];
                                }
                            @endphp

                            @foreach($teams as $idx => $team)
                                <div class="panel panel-info team-card" data-index="{{ $idx }}">
                                    <div class="panel-heading clearfix">
                                        <span class="pull-left" style="padding-top: 5px; font-weight: bold;">
                                            {{ __('Team') }} #<span class="team-number">{{ $idx + 1 }}</span>
                                        </span>
                                        <button type="button" class="btn btn-danger btn-xs pull-right remove-team-btn">
                                            {{ __('Delete Team') }}
                                        </button>
                                    </div>
                                    <div class="panel-body">
                                        <input type="hidden" class="team-id-input" name="team_ids[{{ $idx }}]" value="{{ $team['id'] ?? '' }}">

                                        <div class="form-group">
                                            <label>{{ __('Team Name') }}</label>
                                            <input type="text" class="form-control team-name-input" name="team_names[{{ $idx }}]" value="{{ $team['name'] ?? '' }}" placeholder="e.g. Billing Support" required>
                                        </div>

                                        <div class="form-group">
                                            <label>{{ __('Current Members') }}</label>
                                            <div class="member-badges" style="min-height: 36px; padding: 6px; border: 1px solid #ddd; border-radius: 4px; background: #fafafa;">
                                                @foreach(($team['user_ids'] ?? []) as $uid)
                                                    @if(isset($userMap[$uid]))
                                                        <span class="label label-primary member-tag" data-user-id="{{ $uid }}" style="display: inline-block; font-size: 13px; padding: 5px 8px; margin: 2px;">
                                                            {{ $userMap[$uid] }}
                                                            <a href="#" class="remove-member-btn" style="color: #fff; margin-left: 6px; text-decoration: none;">&times;</a>
                                                            <input type="hidden" class="member-hidden-input" name="team_users[{{ $idx }}][]" value="{{ $uid }}">
                                                        </span>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>

                                        <div class="form-inline">
                                            <select class="form-control add-member-select" style="min-width: 260px;">
                                                <option value="">{{ __('-- Select Agent to Add --') }}</option>
                                                @foreach($users as $u)
                                                    <option value="{{ $u->id }}">{{ $u->getFullName() }} (ID: {{ $u->id }})</option>
                                                @endforeach
                                            </select>
                                            <button type="button" class="btn btn-success add-member-btn">
                                                <i class="glyphicon glyphicon-plus"></i> {{ __('Add Member') }}
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="form-group" style="margin-top: 20px;">
                            <button type="button" class="btn btn-default" id="add-team-btn">
                                <i class="glyphicon glyphicon-plus"></i> {{ __('Create New Team') }}
                            </button>
                            <button type="submit" class="btn btn-primary pull-right">
                                {{ __('Save Teams') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script nonce="{{ method_exists('\Helper', 'cspNonce') ? \Helper::cspNonce() : '' }}">
document.addEventListener('DOMContentLoaded', function () {
    var container = document.getElementById('teams-container');
    var addTeamBtn = document.getElementById('add-team-btn');

    function reindexAll() {
        var cards = container.querySelectorAll('.team-card');
        cards.forEach(function (card, idx) {
            card.setAttribute('data-index', idx);
            var numSpan = card.querySelector('.team-number');
            if (numSpan) numSpan.textContent = idx + 1;

            var idInput = card.querySelector('.team-id-input');
            var nameInput = card.querySelector('.team-name-input');
            if (idInput) idInput.name = 'team_ids[' + idx + ']';
            if (nameInput) nameInput.name = 'team_names[' + idx + ']';

            card.querySelectorAll('.member-hidden-input').forEach(function (inp) {
                inp.name = 'team_users[' + idx + '][]';
            });
        });
    }

    container.addEventListener('click', function (e) {
        // Add member to team
        if (e.target.closest('.add-member-btn')) {
            var card = e.target.closest('.team-card');
            var select = card.querySelector('.add-member-select');
            var userId = select.value;
            if (!userId) return;

            var userLabel = select.options[select.selectedIndex].text;
            var badgesBox = card.querySelector('.member-badges');

            // Prevent duplicate member in same team
            if (badgesBox.querySelector('.member-tag[data-user-id="' + userId + '"]')) {
                select.selectedIndex = 0;
                return;
            }

            var idx = card.getAttribute('data-index');
            var span = document.createElement('span');
            span.className = 'label label-primary member-tag';
            span.setAttribute('data-user-id', userId);
            span.style.cssText = 'display: inline-block; font-size: 13px; padding: 5px 8px; margin: 2px;';
            span.innerHTML = userLabel +
                ' <a href="#" class="remove-member-btn" style="color: #fff; margin-left: 6px; text-decoration: none;">&times;</a>' +
                '<input type="hidden" class="member-hidden-input" name="team_users[' + idx + '][]" value="' + userId + '">';

            badgesBox.appendChild(span);
            select.selectedIndex = 0;
        }

        // Remove member from team
        if (e.target.classList.contains('remove-member-btn')) {
            e.preventDefault();
            e.target.closest('.member-tag').remove();
        }

        // Delete team card
        if (e.target.closest('.remove-team-btn')) {
            var cards = container.querySelectorAll('.team-card');
            if (cards.length > 1) {
                e.target.closest('.team-card').remove();
                reindexAll();
            } else {
                var card = cards[0];
                card.querySelector('.team-name-input').value = '';
                card.querySelector('.member-badges').innerHTML = '';
            }
        }
    });

    // Create new team card
    addTeamBtn.addEventListener('click', function () {
        var firstCard = container.querySelector('.team-card');
        if (!firstCard) return;

        var newCard = firstCard.cloneNode(true);
        newCard.querySelector('.team-id-input').value = 'team_' + Date.now();
        newCard.querySelector('.team-name-input').value = '';
        newCard.querySelector('.member-badges').innerHTML = '';
        newCard.querySelector('.add-member-select').selectedIndex = 0;

        container.appendChild(newCard);
        reindexAll();
    });
});
</script>
@endsection
