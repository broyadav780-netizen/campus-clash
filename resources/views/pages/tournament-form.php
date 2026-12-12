<section class="page-hero compact"><div class="container"><span class="eyebrow">ORGANIZER PORTAL</span><h1>Create tournament</h1></div></section>
<section class="section container">
    <form class="form-panel" method="post" action="<?= e(url('/organizer/tournaments/create')) ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <label class="wide">Tournament name<input type="text" name="name" required maxlength="180"></label>
            <label>Sport<select name="sport_id" required><option value="">Select sport</option><?php foreach ($sports as $sport): ?><option value="<?= e($sport['id']) ?>"><?= e($sport['name']) ?></option><?php endforeach; ?></select></label>
            <label>Participant type<select name="participant_type"><option value="team">Team</option><option value="individual">Individual</option></select></label>
            <label>Start date<input type="date" name="start_date" required></label>
            <label>End date<input type="date" name="end_date" required></label>
            <label>Registration deadline<input type="date" name="registration_deadline" required></label>
            <label>Maximum participants<input type="number" name="max_participants" min="1" value="32" required></label>
            <label>Registration fee (₹)<input type="number" name="registration_fee" min="0" step="0.01" value="0"></label>
            <label class="wide">Venue<input type="text" name="venue" maxlength="255"></label>
            <label class="wide">Description<textarea name="description" rows="5"></textarea></label>
        </div>
        <button class="btn btn-primary btn-lg" type="submit">Create draft</button>
    </form>
</section>

