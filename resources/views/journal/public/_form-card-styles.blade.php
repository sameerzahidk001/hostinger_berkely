<style>
    .journal-form-shell {
        width: 100%;
        box-sizing: border-box;
        padding: 8px 0 28px;
    }
    .journal-form-card {
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        box-shadow: 0 10px 28px rgba(0, 4, 53, 0.08);
        padding: 20px;
        margin: 0 0 22px;
        box-sizing: border-box;
    }
    .journal-form-card h2,
    .journal-form-card h1 {
        margin: 0 0 14px;
        color: #000435;
        font-size: 24px;
        line-height: 1.2;
    }
    .journal-form-card label {
        display: block;
        margin: 0 0 6px;
        color: #000435;
        font-size: 14px;
        font-weight: 600;
    }
    .journal-form-card input[type="text"],
    .journal-form-card input[type="email"],
    .journal-form-card input[type="password"],
    .journal-form-card input[type="tel"],
    .journal-form-card input[type="date"],
    .journal-form-card input[type="file"],
    .journal-form-card select,
    .journal-form-card textarea {
        width: 100%;
        border: 1px solid #d1d5db;
        padding: 8px 10px;
        background: #fff;
        box-sizing: border-box;
        margin: 0 0 12px;
    }
    .journal-form-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0 12px;
    }
    @media (min-width: 768px) {
        .journal-form-grid { grid-template-columns: 1fr 1fr; }
    }
    .journal-form-card button,
    .journal-form-card .journal-form-btn {
        display: inline-block;
        background: #000435;
        color: #fff;
        border: 0;
        padding: 10px 16px;
        cursor: pointer;
        text-decoration: none;
        font-size: 14px;
    }
    .journal-form-error {
        color: #b91c1c;
        font-size: 13px;
        margin: -8px 0 10px;
    }
    .journal-form-note {
        color: #4b5563;
        font-size: 14px;
        margin: 0 0 12px;
    }
    .journal-result-card,
    .journal-news-card,
    .journal-article-card {
        display: block;
        background: #fff;
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        box-shadow: 0 8px 20px rgba(0, 4, 53, 0.08);
        padding: 18px;
        text-decoration: none;
        color: inherit;
        box-sizing: border-box;
    }
</style>
