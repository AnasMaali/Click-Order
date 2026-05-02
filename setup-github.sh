#!/bin/bash
# =============================================
# Click & Order - GitHub Repository Setup
# =============================================
# شغّل هذا السكريبت مرة واحدة لرفع المشروع
# تأكد من تثبيت Git و GitHub CLI أولاً
# =============================================

REPO_NAME="click-and-order"
DESCRIPTION="Smart in-restaurant ordering system — QR table ordering, auto-dispatch to kitchen/bar, POS & invoicing | نظام طلب ذكي للمطاعم"

echo "🚀 إعداد Click & Order Repository..."

# تهيئة Git
git init
git add .

# ⚠️ تأكد من إزالة database.php من التتبع إذا كان موجوداً
git rm --cached database.php 2>/dev/null || true

git commit -m "🎉 Initial commit: Click & Order restaurant system

- Customer QR ordering interface
- Kitchen/Bar display screens  
- Full POS system (direct_purchase)
- Admin dashboard with reports
- Delivery order management
- Invoice history & statistics
- MySQL database schema (menu1_fixed.sql)"

# ربط بـ GitHub (يحتاج GitHub CLI)
# تأكد أنك سجلت دخول: gh auth login
gh repo create $REPO_NAME \
  --description "$DESCRIPTION" \
  --private \
  --source=. \
  --remote=origin \
  --push

echo ""
echo "✅ تم رفع المشروع بنجاح!"
echo "🔗 الرابط: https://github.com/$(gh api user --jq .login)/$REPO_NAME"
